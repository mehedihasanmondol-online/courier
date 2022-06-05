let Models = {};
/// requests and responses for loading image
let requests = 0;
let responses = 0;
let data_sync_from_offline_running = 0;
let offline_connection;
Models.connection = 0;


Models.intervals = [];
Models.scanners = [];
Models.custom_filter = function(obj,key_name,value,list=false,negetive=false){
    let find_item=obj.filter(function(item){
        if (negetive) {
            if (item[key_name] === undefined){
                return true;
            }
            else{
                return item[key_name]!==value;
            }

        }
        else{
            if (item[key_name] === undefined){
                return false;
            }
            else{
                return item[key_name]===value;
            }

        }

    });
    if(list){
        return find_item;
    }
    else{
        for(let x in find_item){
            return find_item[x];
        }
    }
};

Models.filter_in_array = function(filter_list,filter_keys,list=false,negative=false,lower_string = false){
    let keys_list = Object.keys(filter_keys);
    let total_keys = keys_list.length;
    let find_item=filter_list.filter(function(item){
        let true_count = 0;
        if (negative) {
            for (let key in filter_keys){
                let value = filter_keys[key];
                if (item[key] === undefined){
                    true_count++;

                }
                else{
                    if (lower_string){
                        if (typeof item[key] === 'string'){
                            if (item[key].toLowerCase() != value.toLowerCase()){
                                true_count++;
                            }
                        }
                        else{
                            if (item[key]!=value){
                                true_count++;
                            }
                        }
                    }
                    else{
                        if (item[key]!=value){
                            true_count++;
                        }
                    }


                }
            }

        }
        else{
            for (let key in filter_keys){
                let value = filter_keys[key];
                if (item[key] !== undefined){
                    if (lower_string){
                        if (typeof item[key] === 'string'){
                            if (item[key].toLowerCase() == value.toLowerCase()){
                                true_count++;
                            }
                        }
                        else{
                            if (item[key] == value){
                                true_count++;
                            }
                        }
                    }
                    else{
                        if (item[key] == value){
                            true_count++;
                        }
                    }


                }
            }

        }

        if (true_count == total_keys){
            return true;
        }
        else{
            return false;
        }

    });
    if(list){
        return find_item;
    }
    else{
        if (!find_item.length){
            return null;
        }
        else{
            return find_item[0];
        }
    }
};
Models.unique_checker = function (obj_list,checker_obj){
    let find_item=obj_list.filter(function(item){
        let result = true;
        for(let key in item){
            if (key !== "$$hashKey"){
                let value = item[key];
                let checker_value = checker_obj[key];
                if (checker_value === undefined){
                    result = false;
                }
                else{
                    if (checker_value !== value){
                        result =  false;
                    }
                }
            }
        }

        return result;
    });
    let unique = true;
    if (find_item !== undefined){
        if (find_item.length){
            unique = false;
        }
    }
    return unique;
};




Models.not_found_message = function(message="Not found"){
    var html="<div class='md-card'>";
        html+="<div class='md-card-content'>";
        html+="<h2 class='not-found-message'>"+message+"</h2>";
        html+="</div>";
        html+="</div>";
    return html;

};
Models.common_request_object = function(function_name=''){
    let extra_data = false;
    if(function_name === ''){
        console.log('Common request function name empty')
    }
    else{
        extra_data = {
            request_name: function_name,
            request_type:"asset"
        };
    }
    return extra_data;

};
Models.retrive_request_object = function(function_name=''){
    let extra_data = false;
    if(function_name === ''){
        console.log('Retrieve request function name empty')
    }
    else{
        extra_data = {
            request_name: function_name,
            request_type:"get"
        };
    }
    return extra_data;

};

Models.passed_request_object = function(function_name=''){
    let extra_data = false;
    if(function_name === ''){
        console.log('Passed request function name empty')
    }
    else{
        extra_data = {
            request_name: function_name,
            request_type:"post"
        };
    }
    return extra_data;

};
Models.modify_request_object = function(function_name=''){
    let extra_data = false;
    if(function_name === ''){
        console.log('Modify request function name empty')
    }
    else{
        extra_data = {
            request_name: function_name,
            request_type:"update"
        };
    }
    return extra_data;

};
Models.other_request_object = function(function_name=''){
    let extra_data = false;
    if(function_name === ''){
        console.log('Other request function name empty')
    }
    else{
        extra_data = {
            request_name: function_name,
            request_type:"other"
        };
    }
    return extra_data;

};


//processing image on
Models.loading_on = function(){
    if (requests < 1){
        altair_helpers.content_preloader_show('regular');
    }
    requests++;
    // When any form submit first disabled all button in form element
    $("form button").addClass("uk-disabled");
};
Models.loading_off = function (){
    responses++;
    if (requests === responses){
        altair_helpers.content_preloader_hide();
        requests = 0;
        responses = 0;
    }
    //remove disabled all button in form element
    $("form button").removeClass("uk-disabled");
};
Models.small_loading = function(elem,this_switch = 1,result="",size=24){
    if (this_switch){
        let html = "";
        html = "<img src='static/app/assets/img/spinners/spinner_small.gif' width='"+size+"' height='"+size+"'>";
        $(elem).html(html).addClass("uk-disabled")
    }
    else{
        $(elem).html(result).removeClass("uk-disabled");
    }
};

Models.clean = function(form_id) {
    document.getElementById(form_id).reset();
};
Models.modal_close = function () {
    $(".uk-modal-close").click();
};

Models.redirect = function (page_name) {
    window.location=path+page_name;
};
Models.notify = function (message='Changed has been saved',pos="top-center",timeout="5000") {
    UIkit.notify({
        message: message,
        status:  '',
        timeout: timeout,
        group: null,
        pos: pos,
        onClose: function() {

        }
    });

};

Models.have = function (element){
    if($(element).length>0){
        return true;
    }
    else{
        return false;
    }
};
Models.response = function (data) {
    UIkit.modal.info(data);
};
Models.get_form_data = function (form_name) {
    var form_data=new FormData($(form_name)[0]);
    return form_data;

};

Models.confirm = function(action, message = "Are you sure?",oncancel = function () {},options={labels:{Ok:"Ok",Cancel:"Cancel"},onModalShow:function () {}}){

    Models.confirm_positive(message,function () {
        action();
    },function () {
        oncancel();
    },options);
};

Models.delete_confirm = function(action,oncancel = function () {},options={labels:{Ok:"Ok",Cancel:"Cancel"},onModalShow:function () {}}){
    let content = "<h3>Deletion process</h3>";
    content += '<div class="uk-grid modal-with-delete-reason" data-uk-grid-margin="">' +
        '<div class="uk-width-medium-1-1">' +
        '<label>Enter reason</label>'+
        '<input type="text"  class="md-input" name="reason"> '+
        '</div>'+
        '<div class="uk-width-medium-1-1">' +
        '<input type="text" style="display:none;">' +
        '</div>' +
        '<div class="uk-width-medium-1-1">' +
        '<label>Your password</label>'+
        '<input type="password" class="md-input" name="password"> '+
        '</div>';
    content += '</div>';
    Models.confirm_positive(content,function () {
        action();
    },function () {
        oncancel();
    },options);
};


Models.confirm_positive = function(content="Are you sure?", onconfirm, oncancel,custom_options={},confirm_modal_close_manual=false) {
    let UI = UIkit;
    var options = {
        onModalShow:function () {},
        font_size:null
    };
    Object.assign(options,custom_options);
    onconfirm = UI.$.isFunction(onconfirm) ? onconfirm : function(){};
    oncancel  = UI.$.isFunction(oncancel) ? oncancel : function(){};
    options   = UI.$.extend(true, {bgclose:false,stack:true, keyboard:true, modal:true, labels:UI.modal.labels}, UI.$.isFunction(options) ? {}:options);
    let font_size_class = "";
    if (options.font_size === "normal"){
        font_size_class = "normal-font-size";
    }
    var modal = UI.modal.dialog(([
        '<div class="uk-margin uk-modal-content '+font_size_class+'">'+content+'</div>',
        '<div class="uk-modal-footer uk-text-right"><button class="md-btn md-btn-primary js-modal-confirm">'+options.labels.Ok+'</button> <button class="md-btn md-btn-flat js-modal-confirm-cancel">'+options.labels.Cancel+'</button></div>'
    ]).join(""), options);

    modal.element.find(".js-modal-confirm, .js-modal-confirm-cancel").on("click", function(){

        if (confirm_modal_close_manual){
            if (!UI.$(this).is('.js-modal-confirm')){
                oncancel(modal);
                modal.hide();
            }
            else{
                onconfirm(modal)
            }

        }
        else{
            UI.$(this).is('.js-modal-confirm') ? onconfirm(modal) : oncancel(modal);
            modal.hide();
        }

    });
    modal.on('show.uk.modal', function(e){
        options.onModalShow(modal);
    });


    return modal.show();
};


// using jQuery
Models.getCookie = function (name) {
    var cookieValue = null;
    if (document.cookie && document.cookie !== '') {
        var cookies = document.cookie.split(';');
        for (var i = 0; i < cookies.length; i++) {
            var cookie = jQuery.trim(cookies[i]);
            // Does this cookie string begin with the name we want?
            if (cookie.substring(0, name.length + 1) === (name + '=')) {
                cookieValue = decodeURIComponent(cookie.substring(name.length + 1));
                break;
            }
        }
    }
    return cookieValue;
};
Models.csrftoken = Models.getCookie('csrftoken');

Models.request = function (form_name,call_back,loading=true,extra_data=[],extra_images=[],fancy_tree=[]){
    var form_data=Models.get_form_data(form_name);
    for(item in extra_images){
        form_data.append(extra_images[item],document.getElementById(extra_images[item]).files[0]);
    }
    var tree_keys=Object.keys(fancy_tree);
    if(tree_keys.length>0){

        for(item in fancy_tree){    $(fancy_tree[item].element_name).fancytree("getTree").generateFormElements(fancy_tree[item].selected_name,fancy_tree[item].active_name);

        }
        form_data=Models.get_form_data(form_name);
    }
    for(item in extra_data){
        var field_name=extra_data[item].name;
        var value=extra_data[item].value;
        form_data.append(field_name,value);

    }
    let token = form_data.get("csrfmiddlewaretoken");
    if (!token){
        if(form_name === ""){
            form_data.append("csrfmiddlewaretoken",Models.csrftoken);
        }
        else {
            // form_data.append("csrfmiddlewaretoken",document.getElementsByName('csrfmiddlewaretoken')[0].value);
        }

    }

    if(loading){
       Models.loading_on();
       }

    $.ajax({
        url:"/control/request/",
        data:form_data,
        type:"POST",
        processData: false,
        contentType: false,
        // dataType:"json",
        success:function(data,status){
            if (loading) {
                Models.loading_off();
            }
            call_back(data,status);
        },
        complete:function (xhr,status) {
            if(status != "success"){
                let error=xhr.responseText;
                console.log(error);
            }
        }

    });
};

Models.form_data_maker = function (form_element_name,extra_data={},extra_images=[],fancy_tree=[],data_list=[]) {
    // form name format like ("element")/ like jquery selector
    var form_data=Models.get_form_data(form_element_name);

    // Image an array []
    //format is array = [file_input_id_name]
    //example <input type='file' id='image'> array key is (image)
    for(item in extra_images){
        form_data.append(extra_images[item],document.getElementById(extra_images[item]).files[0]);
    }

    // tree make follow the fancytree rules
    //array format [{},{}]
    // tree = [
    //      {
    //         element_name:".categories.fancytree_radio" ,
    //         selected_name:"category" ,
    //         active_name:"parent"
    //      }
    //  ];
    //
    //
    for(item in fancy_tree){
        if ($(fancy_tree[item].element_name).length){
            $(fancy_tree[item].element_name).fancytree("getTree").generateFormElements(fancy_tree[item].selected_name,fancy_tree[item].active_name);

        }

    }
    form_data=Models.get_form_data(form_element_name);

    // extra data followed by object = {name:"xxxx",age:"xxx",other:"xxxx"}
    for(var item in extra_data){
        var field_name= item;
        var value=extra_data[item];
        form_data.append(field_name,value);
    }
    //csrf token for python security
    // form_data.append("csrfmiddlewaretoken",Models.csrftoken);
    // for(x of form_data.values()){
    //     console.log(x);
    // }


    //data list as form data
    for (let item of data_list){
        let name = item.name;
        let value = item.value;
        let file = item.file;
        if (file === undefined){
            form_data.append(name,value)
        }
        else{
            form_data.append(name,value,file)
        }

    }

    return form_data;

};

//// angular js support
Models.active_button = function (){
    return $("button[active='true']").attr('data-button-name');
};

Models.add_action = function(response,$location=null,url=""){
     let status = response.status;
    if (status){
        ///First notify a message top bar
        let message = response.messages;
            message = Models.notify_message(message);
        let active_button = Models.active_button();
        if(active_button === 'save_and_new'){
            Models.clean("form");
            Models.update_inputs();
        }
        // If button name save, page redirect to profile page
        else{
            if (url !== ""){
                $location.path(url);
            }
            else{
                if(active_button === 'save_and_new'){
                    // Models.clean("form");
                    $("[type='reset']").click();
                    // console.log($("[type='reset']"));
                    Models.update_inputs();
                }
            }

        }
    }
};

Models.information_filter = function(data){
    let messages = Models.unique_array(data.messages);
    let errors = Models.unique_array(data.errors);
    let m_length = messages.length;
    let e_length = errors.length;
    let info_html = "";
    // If message available
    if(!data.status){
        if (m_length) {
            let message_html = "<h3>Message</h3>";
            for (let message in messages) {
                message_html += "<p>" + messages[message] + "</p>";
            }
            info_html += message_html;
        }
    }
    // If error available
    if (e_length) {
        let error_html = "<h3>Error</h3>";
        for (let error in errors) {
            error_html += "<p>" + errors[error] + "</p>";
        }
        info_html += error_html;
    }
    return info_html;
};
Models.informer = function(data){
    if(data.status !== undefined) {
        // if (!data.status) {
        let messages = data.messages;
        let errors = data.errors;
        let m_length = messages.length;
        let e_length = errors.length;
        let info_html = Models.information_filter(data);
        if (e_length) {
            console.log(data)
        }
        if(info_html){
            Models.smart_informer(1,info_html);
        }

    }
};
Models.server_response = function(data){
    let html = "<h3>Server response</h3>";
    html += data;
    Models.smart_informer(1,html);
};

Models.is_number = function(str){
    let result = false;
    let check = str.toString().search(/^[+-]?(?=.)(?:\d+,)*\d*(?:\.\d+)?$/);
    if (check === 0){
        result = true;
    }
    return result;
};
Models.is_multiple_form_key = function(str){
    let result = false;
    let check = str.toString().search(/^.+[\[][\]]$/);
    if (check === 0){
        result = true;
    }
    return result;
};

Models.$http = function($http,data,call_back,loading = true,request_url="request",validation = true,$scope=null){
    if(loading){
        Models.loading_on();
        /// disable sub button of form
        $("form button").addClass("disabled");
    }
    //// if bangla language support all bangla number convert into english
    let bangla_switch = Models.bangla_switch();
    if (bangla_switch){
        let entries = data.entries();
        let multiple_entries = [];
        for (let entry of entries){
            let key = entry[0];
            let value = entry[1];
            let b2e = Models.number_conversion(value,"b2e");
            if (Models.is_number(b2e)){
                if (Models.is_multiple_form_key(key)){
                    multiple_entries.push({
                        key: key,
                        value: b2e
                    });
                }
                else{
                    data.set(key,b2e);
                }

            }
            else{
                if (Models.is_multiple_form_key(key)){
                    multiple_entries.push({
                        key: key,
                        value: value
                    });
                }
            }

        }
        if (multiple_entries.length){
            let unique_multiple_entries = Models.unique_array(multiple_entries);
            for (let entry of unique_multiple_entries){
                data.delete(entry.key);
            }
            for (let entry of multiple_entries){
                data.append(entry.key,entry.value);
            }

        }
    }

    if (Models.connection){
        // console.log("http request");
        // console.log(data.get("request_name") + "\n\n");

        // for (let entry of data.entries()) {
        //     let key = entry[0];
        //     let value = entry[1];
        //     console.log(key+": "+value);
        // }


        // When connection is on
        $http({
            method : "POST",
            url : request_url,
            data : data,
            headers: { 'Content-Type': undefined},
        }).then(
            function (response) {
                $("form button").removeClass("disabled");
                let data = response.data;
                let status = response.status;
                if (loading){
                    Models.loading_off();
                }
                call_back(data,status);
                if (validation){
                    Models.informer(data);
                    if (typeof data !== "object"){
                        Models.server_response(data);
                    }
                }

            },
            function(response) {
                $("form button").removeClass("disabled");
                let data = response.data;
                if (data === undefined){
                    data = response;
                }
                if (loading){
                    Models.loading_off();
                }
                if (validation){
                    if (typeof data !== "object"){
                        Models.server_response(data);
                    }
                }

            })
    }
    else{
        if (Models.offline_switch && Number(offline_switch)){
            Models.offline_request_response(data,function (response) {
                $http({
                    method : "POST",
                    url : request_url,
                    data : data,
                    headers: { 'Content-Type': undefined},
                }).then(
                    function () {
                        if (loading){
                            Models.loading_off();
                            $("form button").removeClass("disabled");
                        }
                        call_back(response);
                        if (validation){
                            Models.informer(response);
                            if (typeof data !== "object"){
                                Models.server_response(response);
                            }
                        }

                    },
                    function(response) {


                    })
            },$scope);
        }
        else{
            Models.smart_informer(1,"Your connection has been lost");
        }



    }
};

Models.offline_request_response = function(data,call_back,$scope=null){
    if (!offline_connection){
        Models.offline_script_load(function () {
            offline_connection = new JsStore.Instance();
            offline_connection.openDb("heeshab").then(function () {
                Models.offline_request_handler(offline_connection,data,function (response) {
                    call_back(response);
                },$scope);
            }).catch(function (error) {
                call_back({
                    status: 0,
                    errors: [error.message],
                    messages: []
                });
            });
        });
    }
    else{
        Models.offline_request_handler(offline_connection,data,function (response) {
            call_back(response);
        },$scope);
    }
};
Models.set_offline_connection = function($rootScope,call_back){
    let offline_setting = Models.user_setting_by_key("offline",$rootScope);
    if (Number(offline_setting.active)){
        if (!offline_connection){
            Models.offline_script_load(function () {
                offline_connection = new JsStore.Instance();
                offline_connection.openDb("heeshab").then(function () {
                    call_back(offline_connection,1);
                }).catch(function (error) {
                    call_back(offline_connection,0);
                });
            });
        }
        else{
            call_back(offline_connection);
        }
    }

};

Models.offline_request_handler = function(connection,form_data,call_back,$scope=null){
    let request_name = form_data.get("request_name");
    let return_object = {
        status:0,
        messages:[],
        errors:[],
    };

    if (request_name){
        let split_request_name = request_name.split("(");
        let just_name_of_request = split_request_name[0];
        if (just_name_of_request !== undefined){
            let parameters_part  = split_request_name[1].split(")")[0];
            let parameters = parameters_part.split(",");

            let limit = 0;
            let skip = 0;
            let count = false;

            if (just_name_of_request === "documents"){
                let document_type = form_data.get("document_type");
                let type_option = form_data.get("type_option");
                if (document_type === "invoice" && type_option === "cash_sale"){
                    if (parameters[0] !== undefined){
                        limit  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                        limit  = Number(limit);
                    }
                    if (parameters[1] !== undefined){
                        skip  = Models.rtrim(Models.ltrim(parameters[1],"'"),"'");
                        skip  = Number(skip);
                    }

                    if (parameters[2] !== undefined){
                        if (parameters[2] === "true" || parameters[2] === "1" || parameters[2] === "'1'"){
                            count = true;
                        }
                        else if(parameters[2] === "false" || parameters[2] === "0" || parameters[2] === "'0'"){
                            count = false;
                        }

                        else{
                            count  = Number(parameters[2]);
                        }


                    }
                    let keyword = false;
                    let get_keyword = form_data.get("keyword");
                    if (get_keyword){
                        keyword = get_keyword;
                    }
                    let table_1_query = {
                        table:'documents',
                        column:'id',
                        where:{
                            active:{
                                "<": 2
                            },
                            type:document_type,
                            type_option:type_option

                        }
                    };
                    if (keyword){
                        table_1_query.where.member_id = {
                            like:"%"+keyword+"%"
                        }
                    }

                    if (!count){
                        table_1_query.order = {
                            by:"id",
                            type:"desc"
                        };
                    }
                    let join_login_1 = {
                        table1:table_1_query,
                        join:'inner',
                        table2:{
                            table:'invoice_bills',
                            column:'document_row_id'
                        },
                        nextJoin: {
                            table: "invoice_bills",
                            column: "receiver_id"
                        }
                    };
                    let join_logic_2 = {
                        table1: join_login_1,
                        join: 'left',
                        table2: {
                            table: "customer_vendors",
                            column: "user_id"
                        }
                    };
                    if (count){
                        connection.count({
                            from:join_logic_2,
                        }).then(function (result) {
                            return_object.total = result;
                            return_object.status = 1;
                            call_back(return_object);
                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        })
                    }
                    else{
                        let query = {
                            from:join_logic_2,
                        };
                        if (limit){
                            query.limit = limit;
                        }
                        if (skip){
                            query.skip = skip;
                        }
                        connection.select(query).then(function (result) {

                            let results = [];
                            for (let document of result){
                                let new_result = document.documents;
                                let customer_vendor = document.customer_vendors;
                                let invoice_bill = document.invoice_bills;
                                new_result.authorized = new_result.authorization_status;
                                new_result.doc_time = moment(new_result.time,"YYYY-MM-DD hh:mm:ss").format("DD MMMM");
                                new_result.receiver_name = customer_vendor.name;
                                new_result.distribution_status = invoice_bill.distribution_status;
                                new_result.receiver_image = "static/app/assets/img/default/profile.png";

                                results.push(new_result)
                            }
                            return_object.find_data = results;
                            return_object.status = 1;
                            call_back(return_object);
                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });
                    }

                }
                else{
                    return_object.messages.push("This request only allow for online mode.");
                    call_back(return_object);
                }


            }
            else if(just_name_of_request === "basic_info"){
                connection.select({
                    from:"basic_requirements",
                    where:{
                        type:"basic_info"
                    }
                }).then(function (result) {
                    if (result.length){
                        let basic_info = result[0].data;
                        let logged_user_id = Cookies.get("logged_user_id");
                        if (logged_user_id === undefined){
                            let keys = Object.keys(basic_info);
                            let not_need = ["logged_user_id","logged_user","logged_branch","logged_branch_id","last_activate_branch"];
                            let new_basic_info = {};
                            for(let key of keys){
                                let index = not_need.indexOf(key);
                                if (index === -1){
                                    new_basic_info[key] = basic_info[key];
                                }
                            }
                            basic_info = new_basic_info;
                        }

                        return_object.basic_info = basic_info;
                        return_object.status = 1;
                        call_back(return_object);
                    }
                    else{
                        return_object.errors.push("Basic info not found");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });
            }
            else if(just_name_of_request === "activate_branch"){
                connection.select({
                    from:"basic_requirements",
                    where:{
                        type:"basic_info"
                    }
                }).then(function (result) {
                    if (result.length){
                        return_object.basic_info = result[0].data;;
                        return_object.status = 1;
                        call_back(return_object);
                    }
                    else{
                        return_object.errors.push("Basic info not found");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });
            }

            else if(just_name_of_request === "settings_by_controller"){
                connection.select({
                    from:"basic_requirements",
                    where:{
                        type:"controller_settings"
                    }
                }).then(function (result) {
                    if (result.length){
                        return_object = result[0].data;
                    }
                    else{
                        return_object.errors.push("Controller settings not found");
                    }
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });
            }
            else if(just_name_of_request === "main_menus"){
                connection.select({
                    from:"basic_requirements",
                    where:{
                        type:"main_menus"
                    }
                }).then(function (result){
                    if (result.length){
                        return_object.find_data = result[0].list;
                        return_object.status = 1;
                    }
                    else{
                        return_object.errors.push("Main menus not found");
                    }
                    call_back(return_object);

                }).catch(function (error) {
                    console.log(error);
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });
            }
            else if(just_name_of_request === "total_unread_notification"){
                return_object = {
                    self:0,
                    other:0,
                    total:0
                };
                call_back(return_object);
            }
            else if(just_name_of_request === "get_document"){
                let document_id = 0;
                if (parameters[0] !== undefined){
                    document_id  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }
                Models.offline_get_document(connection,document_id,function (document_info) {
                    call_back(document_info);
                });

            }
            else if(just_name_of_request === "login"){
                let mobile_number = form_data.get("mobile");
                let password = form_data.get("password");
                if (mobile_number){
                    mobile_number = mobile_number.substr(-10);
                }
                if (password){
                    password = Models.MD5(password);
                }
                connection.select({
                    from:"controllers",
                    where:{
                        password:password,
                        mobile:{
                            like:"%"+mobile_number
                        }
                    }
                }).then(function (result) {
                    if (result.length){
                        let logged_user = result[0];
                        connection.select({
                            from:"basic_requirements",
                            where:{
                                type:"basic_info"
                            }
                        }).then(function (result) {
                            if (result.length){
                                let basic_info = result[0].data;
                                let logged_user_id = Cookies.set("logged_user_id",logged_user.document_row_id);
                                return_object.basic_info = basic_info;
                                return_object.status = 1;
                                call_back(return_object);
                            }
                            else{
                                return_object.errors.push("Basic info not found");
                                call_back(return_object);
                            }

                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });
                    }
                    else{
                        return_object.messages.push("Mobile or password not correct!");
                        call_back(return_object);
                    }
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if(just_name_of_request === "logout"){
                connection.select({
                    from:"basic_requirements",
                    where:{
                        type:"basic_info"
                    }
                }).then(function (result) {
                    if (result.length){
                        let basic_info = result[0].data;
                        let main_domain = basic_info.main_domain;
                        let protocol = basic_info.site_protocol;
                        let redirect_link = protocol+"://";
                        if (basic_info.sub_domain){
                            redirect_link += basic_info.sub_domain+".";
                        }
                        redirect_link += main_domain+"/login";
                        return_object.status = 1;
                        return_object.redirect_url = redirect_link;
                        Cookies.remove("logged_user_id");
                        call_back(return_object);
                    }
                    else{
                        return_object.errors.push("Basic info not found");
                        call_back(return_object);
                    }
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }

            else if (just_name_of_request === "cart_items"){
                let item_ids_string  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                let item_ids = item_ids_string.split(",");

                let join_logic_1 = {
                    table1:{
                        table:"items",
                        column:"item_id",
                        where:{
                            item_id:{
                                in:item_ids
                            },
                            active:{
                                "<": 2
                            }
                        }
                    },
                    join:'inner',
                    table2:{
                        table:'branch_items',
                        column:'item_id'
                    },

                };

                let query = {
                    from:join_logic_1,
                };

                connection.select(query).then(function (result) {

                    // item units merge and arrage data
                    connection.select({
                        from:"item_units",
                        where:{
                            item_id:{
                                in:item_ids
                            }
                        }
                    }).then(function (units) {
                        let items = [];
                        for (let item of result){
                            let new_item = item.items;
                            let branch_item_info = item.branch_items;
                            new_item.stock = branch_item_info.stock;
                            new_item.image = "static/app/assets/img/default/item.png";
                            let item_id = new_item.item_id;
                            let filter_units = Models.filter_in_array(units,{item_id:item_id},true);
                            new_item.units = filter_units;
                            items.push(new_item);
                        }
                        return_object.find_data = items;
                        return_object.status = 1;
                        call_back(return_object);
                    }).catch(function (error) {
                        return_object.errors.push(error.message);
                        call_back(return_object);
                    });

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "cart_users"){
                let user_ids_string  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                let user_ids = user_ids_string.split(",");
                let query = {
                    from:"customer_vendors",
                    where:{
                        user_id:{
                            in:user_ids
                        }
                    }
                };

                connection.select(query).then(function (result) {
                    return_object.find_data = result;
                    return_object.status = 1;
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "tags"){
                let type  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                let query = {
                    from:"tags",
                    where:{
                        type:type,
                        active:{
                            "<": 2
                        }
                    }
                };

                connection.select(query).then(function (result) {
                    return_object.find_data = result;
                    return_object.status = 1;
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "estimate_branch_items"){
                let keyword  = "";
                if (parameters[0] !== undefined){
                    keyword  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }

                let table_1_query = {
                    table:"items",
                    column:'item_id',
                    where:{
                        active:{
                            "<": 2
                        }
                    }
                };
                if (keyword !== ""){
                    table_1_query.where.name = {
                        like:"%"+keyword+"%"
                    }
                }

                let join_login_1 = {
                    table1:table_1_query,
                    join:'inner',
                    table2:{
                        table:'branch_items',
                        column:'item_id'
                    },
                    nextJoin: {
                        table: "items",
                        column: "default_unit_id"
                    }
                };
                let join_logic_2 = {
                    table1: join_login_1,
                    join: 'left',
                    table2: {
                        table: "item_units",
                        column: "id"
                    }
                };
                let query = {
                    from:join_logic_2,
                    limit: 20
                };

                connection.select(query).then(function (result) {

                    let results = [];
                    let item_ids = [];
                    for (let item_data of result){
                        let new_result = item_data.items;
                        let branch_item_info = item_data.branch_items;
                        if (branch_item_info){
                            if (new_result.for_sale){
                                let unit_info = item_data.item_units;
                                new_result.stock = branch_item_info.stock;
                                new_result.image = "static/app/assets/img/default/item.png";
                                new_result.unit_name = unit_info.unit_name;
                                results.push(new_result);
                                item_ids.push(new_result.item_id);
                            }

                        }

                    }
                    /// get units and merge
                    connection.select({
                        from:"item_units",
                        where:{
                            item_id:{
                                in:item_ids
                            }
                        }
                    }).then(function (units) {
                        if (units.length){
                            let i = 0;
                            for (let item_id of item_ids){
                                let filter_units = Models.filter_in_array(units,{item_id:item_id},true);
                                results[i].units = filter_units;
                                i++;
                            }
                        }

                        return_object.find_data = results;
                        return_object.status = 1;
                        call_back(return_object);

                    }).catch(function (error) {
                        return_object.errors.push(error.message);
                        call_back(return_object);
                    });


                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });



            }
            else if (just_name_of_request === "request_data_list"){
                let collection_name  = null;
                if (parameters[0] !== undefined){
                    collection_name  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }

                if (parameters[1] !== undefined){
                    limit  = Models.rtrim(Models.ltrim(parameters[1],"'"),"'");
                    limit  = Number(limit);
                }
                if (parameters[2] !== undefined){
                    skip  = Models.rtrim(Models.ltrim(parameters[2],"'"),"'");
                    skip  = Number(skip);
                }

                if (parameters[3] !== undefined){
                    if (parameters[3] === "true" || parameters[3] === "1" || parameters[3] === "'1'"){
                        count = true;
                    }
                    else if(parameters[3] === "false" || parameters[3] === "0" || parameters[3] === "'0'"){
                        count = false;
                    }

                    else{
                        count  = Number(parameters[3]);
                    }


                }

                if (collection_name === "branch_items"){
                    let keyword = $(".header_main_search_input").val();
                    let table_1_query = {
                        table:"items",
                        column:'item_id',
                        where:{
                            active:{
                                "<": 2
                            },
                        }
                    };
                    if (keyword !== ""){
                        table_1_query.where.name = {
                            like:"%"+keyword+"%"
                        }
                    }

                    if (!count){
                        table_1_query.order = {
                            by:"id",
                            type:"desc"
                        };
                    }
                    let join_login_1 = {
                        table1:table_1_query,
                        join:'inner',
                        table2:{
                            table:'branch_items',
                            column:'item_id'
                        },
                        nextJoin: {
                            table: "items",
                            column: "default_unit_id"
                        }
                    };
                    let join_logic_2 = {
                        table1: join_login_1,
                        join: 'left',
                        table2: {
                            table: "item_units",
                            column: "id"
                        }
                    };
                    if (count){
                        connection.count({
                            from:join_logic_2,
                        }).then(function (result) {
                            return_object.total = result;
                            return_object.status = 1;
                            call_back(return_object);
                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        })
                    }
                    else{
                        let query = {
                            from:join_logic_2,
                        };
                        if (limit){
                            query.limit = limit;
                        }
                        if (skip){
                            query.skip = skip;
                        }

                        connection.select(query).then(function (result) {

                            let results = [];
                            let item_ids = [];
                            for (let item_data of result){
                                let new_result = item_data.items;
                                let branch_item_info = item_data.branch_items;
                                if (branch_item_info){
                                    if (new_result.for_sale) {
                                        let unit_info = item_data.item_units;
                                        new_result.stock = branch_item_info.stock;
                                        new_result.image = "static/app/assets/img/default/item.png";
                                        new_result.unit_name = unit_info.unit_name;
                                        results.push(new_result);
                                        item_ids.push(new_result.item_id);
                                    }
                                }

                            }

                            /// get units and merge
                            connection.select({
                                from:"item_units",
                                where:{
                                    item_id:{
                                        in:item_ids
                                    }
                                }
                            }).then(function (units) {
                                let i = 0;
                                for (let item_id of item_ids){
                                    let filter_units = Models.filter_in_array(units,{item_id:item_id},true);
                                    results[i].units = filter_units;
                                    i++;
                                }

                                return_object.find_data = results;
                                return_object.status = 1;

                                call_back(return_object);
                            }).catch(function (error) {
                                return_object.errors.push(error.message);
                                call_back(return_object);
                            });


                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });
                    }
                }


            }
            else if(just_name_of_request === "user_setting_update"){
                connection.select({
                    from:"basic_requirements",
                    where:{
                        type:"controller_settings"
                    }
                }).then(function (result) {
                    if (result.length){
                        let setting_data = result[0].data;
                        let type = form_data.get("type");
                        let value = form_data.get("value");
                        let new_object = {};
                        new_object[type] = value;
                        Object.assign(setting_data,new_object);
                        connection.update({
                            in:"basic_requirements",
                            set:{
                                data:setting_data,
                                edited: 1
                            },
                            where:{
                                type:"controller_settings"
                            }
                        }).then(function (rowsUpdated) {
                            if (rowsUpdated){
                                return_object.status = 1;
                            }
                            call_back(return_object);
                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });
                    }
                    else{
                        return_object.errors.push("Controller setting info not found");
                    }
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });
            }
            else if(just_name_of_request === "add_invoice_bill"){
                Models.offline_add_invoice_bill(connection,$scope,function (response) {
                    call_back(response);
                });

            }
            else if(just_name_of_request === "order"){
                let date = moment().format("YYYY-MM-DD");
                form_data.append("issue_date",date);
                form_data.append("due_day",0);
                form_data.append("note","From pos");
                form_data.append("order_from_pos",true);
                Models.offline_add_invoice_bill(connection,$scope,function (calculation_object) {

                    function payment_possibility(p_call_back){
                        /// if user have advance balance then a auto payment true
                        let bank_type = form_data.get("bank_type");
                        if (bank_type === 'self'){
                            let net_payable_amount = calculation_object.net_payable_amount;
                            connection.select({
                                from:"customer_vendors",
                                where:{
                                    user_id:calculation_object.receiver_id,
                                }
                            }).then(function (result) {
                                // console.log(result);
                                if (result.length) {
                                    let user_info = result[0];
                                    if (user_info.balance >= net_payable_amount) {
                                        p_call_back(1);
                                    }
                                    else{
                                        p_call_back(0,"Insufficient balance");
                                    }
                                }
                                else{
                                    p_call_back(0,"User info not found");
                                }
                            });
                        }
                        else{
                            p_call_back(1);
                        }
                    }
                    payment_possibility(function (status,error_message) {
                        if (status){
                            Models.offline_add_invoice_bill(connection,$scope,function (response) {
                                if (response.data !== undefined){
                                    let document_row_id = response.data.id;
                                    connection.select({
                                        from:"invoice_bills",
                                        where:{
                                            document_row_id:document_row_id
                                        }
                                    }).then(function (result) {
                                        if (result.length){
                                            let net_payable_amount = result[0].net_payable_amount;
                                            form_data.append("amount",net_payable_amount);
                                            form_data.append("document_row_id",document_row_id);
                                            Models.offline_payment(connection,form_data,$scope,function (payment_response) {
                                                payment_response.data = response.data;
                                                payment_response.stock_updates = response.stock_updates;
                                                call_back(payment_response);
                                            });
                                        }
                                        else{
                                            return_object.errors.push("Invoice bill info not found for order");
                                            call_back(return_object);
                                        }
                                    }).catch(function (error) {
                                        return_object.errors.push(error.message);
                                        call_back(return_object);
                                    });
                                }
                                else{
                                    return_object = response;
                                    return_object.errors.push("Invoice bill data not found after add");
                                    call_back(return_object);
                                }
                            },true);
                        }
                        else{
                            return_object.messages.push(error_message);
                            call_back(return_object);
                        }
                    });


                },true,true);

            }

            else if(just_name_of_request === "document_authorize"){
                let document_row_id  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                let logged_user_id = form_data.get("logged_user_id");
                connection.insert({
                    into:"authorized_documents",
                    values:[{
                        document_row_id:Number(document_row_id),
                        user_id: logged_user_id,
                        new_added: 1,
                        edited: 0,
                        deleted: 0,
                    }],
                }).then(function (rowsUpdated) {
                    if (rowsUpdated){
                        return_object.status = 1;
                    }
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });
            }
            else if(just_name_of_request === "document_deleter"){
                let document_id  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                Models.offline_get_document(connection,document_id,function (document_info) {
                    if (document_info.id !== undefined){
                        /// delete record from documents collection
                        let document_row_id = document_info.document_row_id;
                        connection.update({
                            in:"documents",
                            where:{
                                id:document_row_id
                            },
                            set:{
                                active: 2,
                                deleted: 1
                            }
                        }).then(function (rows_deleted) {
                            if (rows_deleted){
                                /// delete record from invoice bills collection
                                connection.update({
                                    in:"invoice_bills",
                                    where:{
                                        document_row_id:document_row_id
                                    },
                                    set:{
                                        active: 2
                                    }
                                }).then(function (rows_deleted) {
                                    if (rows_deleted){
                                        /// delete record from invoice bill items
                                        connection.update({
                                            in:"invoice_bill_items",
                                            where:{
                                                document_row_id:document_row_id
                                            },
                                            set:{
                                                active: 2
                                            }
                                        }).then(function (rows_deleted) {
                                            if (rows_deleted){

                                                // stock reverse
                                                let items = document_info.items;
                                                let stock_updates = [];
                                                for(let item of items){
                                                    stock_updates.push({
                                                        update_amount:item.flat_quantity,
                                                        item_id:item.item_id
                                                    });
                                                }
                                                let fns = {};
                                                fns.multiple_insert = function(stock_updates,call_back){
                                                    let update_data = stock_updates[0];

                                                    connection.update({
                                                        in:"branch_items",
                                                        set:{
                                                            stock:{
                                                                "+":Number(update_data.update_amount)
                                                            }
                                                        },
                                                        where:{
                                                            item_id:update_data.item_id
                                                        }
                                                    }).then(function () {
                                                        stock_updates.shift();
                                                        if (stock_updates.length){
                                                            fns.multiple_insert(stock_updates,function () {
                                                                call_back(1);
                                                            });
                                                        }
                                                        else{
                                                            call_back(1);
                                                        }

                                                    }).catch(function (error) {
                                                        Models.notify(error.message);
                                                        call_back(0,error.message);
                                                    });
                                                };

                                                fns.multiple_insert(stock_updates,function (status) {
                                                    return_object.status = 1;
                                                    return_object.messages.push("Document delete done");
                                                    call_back(return_object);

                                                });
                                            }
                                            else{
                                                Models.notify("rows not remove into invoice bill items collection");
                                            }
                                        }).catch(function (error) {
                                            return_object.errors.push(error.message);
                                            call_back(return_object);
                                        });
                                    }
                                    else{
                                        Models.notify("rows not remove into invoice bills collection");
                                    }
                                }).catch(function (error) {
                                    return_object.errors.push(error.message);
                                    call_back(return_object);
                                });
                            }
                            else{
                                Models.notify("rows not remove into documents collection");
                            }
                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });
                    }
                    else{
                        return_object.errors.push("Document info not found");
                        call_back(return_object);
                    }
                });

            }
            else if(just_name_of_request === "payment"){
                Models.offline_payment(connection,form_data,$scope,function (response) {
                    call_back(response);
                });


            }
            else if (just_name_of_request === "bank_cashes"){
                let query = {
                    from:"bank_cashes",
                };
                connection.select(query).then(function (result) {
                    return_object.find_data = result;
                    return_object.status = 1;
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "accounts_types_data"){
                let query = {
                    from:"map_sources",
                };
                connection.select(query).then(function (result) {
                    for (let item of result){
                        item.grand_parent_name = "Liabilities";
                        item.parent_name = "Sales Taxes";
                    }
                    return_object.find_data = result;
                    return_object.status = 1;
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }

            else if (just_name_of_request === "categories"){
                let query = {
                    from:"categories",
                };
                connection.select(query).then(function (result) {
                    return_object.find_data = result;
                    return_object.status = 1;
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }

            else if (just_name_of_request === "estimate_customer_vendors"){
                let keyword;
                if (parameters[1] !== undefined){
                    keyword  = Models.rtrim(Models.ltrim(parameters[1],"'"),"'");
                }
                let query = {
                    from:"customer_vendors",
                    limit:20,
                    where:{
                        active:{
                            "<": 2
                        }
                    }
                };
                if (keyword !== "" && !null){
                    query.where.name = {
                        like: "%"+keyword+"%"
                    };
                }
                connection.select(query).then(function (result) {
                    return_object.find_data = result;
                    return_object.status = 1;
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "item_units"){
                let item_id;
                if (parameters[0] !== undefined){
                    item_id  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }
                let query = {
                    from:"item_units",
                    where:{
                        item_id:item_id,
                        active:{
                            "<": 2
                        }
                    }
                };

                connection.select(query).then(function (result) {
                    return_object.find_data = result;
                    return_object.status = 1;
                    call_back(return_object);
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }

            else if (just_name_of_request === "add_customer_vendor"){
                let $rootScope = $scope.rootScope;
                let user_type;
                if (parameters[0] !== undefined){
                    user_type  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }
                /// last customer id
                connection.select({
                    from:"customer_vendors",
                    order:{
                        by:"id",
                        type:"desc"
                    }
                }).then(function (result) {
                    let last_customer_vendor_id = 0;
                    if (result.length){
                        last_customer_vendor_id = result[0].id;
                    }
                    // user info
                    Models.user_device_and_row_id($rootScope,function (user_info) {
                        let user_row_id = user_info.logged_user_row_id;
                        if (user_row_id !== undefined){
                            let device = user_info.device;
                            /// id maker
                            Models.id_maker($rootScope,user_type,user_row_id,device,"",function (customer_id) {
                                if (customer_id){
                                    // create member_id_maker
                                    Models.member_id_maker($rootScope,user_type,user_row_id,device,function (customer_member_id) {
                                        if (customer_member_id){
                                            let name = form_data.get("name");
                                            let email = form_data.get("email") || "";
                                            let company_name = form_data.get("company_name") || "";
                                            let mobile = form_data.get("mobile");
                                            let address_line_1 = form_data.get("address_line_1");
                                            let address_line_2 = form_data.get("address_line_2") || "";
                                            let area = form_data.get("area") || "";
                                            let active = 1;
                                            let time = moment().format("YYYY-MM-DD hh:mm:ss");
                                            let customer_row = {
                                                id:last_customer_vendor_id + 1,
                                                branch_id:null,
                                                user_id:customer_id,
                                                member_id:customer_member_id,
                                                name:name,
                                                company_name:company_name,
                                                email:email,
                                                mobile:mobile,
                                                address_line_1:address_line_1,
                                                address_line_2:address_line_2,
                                                area:area,
                                                active:active,
                                                time:time,
                                                image:"static/app/assets/img/default/profile.png",
                                                nid:"",
                                                trade_license:"",
                                                balance: 0,
                                                referrer:"",
                                                referral_bonus_level: 0,
                                                sms_balance: 0,
                                                database_update:1,
                                                database_update_time:time,
                                                database_update_message:"Up to date",
                                                business_category: null,
                                                new_added: 1,
                                                edited: 0,
                                                deleted: 0

                                            };
                                            connection.insert({
                                                into:"customer_vendors",
                                                values:[customer_row]
                                            }).then(function (inserted_rows) {
                                                if (inserted_rows){
                                                    return_object.member_id = customer_member_id;
                                                    return_object.status = 1;
                                                    call_back(return_object);
                                                }
                                                else{
                                                    return_object.errors.push("New user not insert");
                                                    call_back(return_object);
                                                }
                                            }).catch(function (error) {
                                                return_object.errors.push(error.message);
                                                call_back(return_object);
                                            })
                                        }
                                        else{
                                            return_object.errors.push("New user member id not create");
                                            call_back(return_object);
                                        }



                                    });
                                }
                                else{
                                    return_object.errors.push("New user id not create");
                                    call_back(return_object);
                                }

                            });
                        }
                        else{
                            return_object.errors.push("User info not found");
                            call_back(return_object);
                        }

                    });

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "edit_customer_vendor"){
                let name = form_data.get("name");
                let user_id = form_data.get("user_id");
                let member_id = form_data.get("member_id");
                let email = form_data.get("email") || "";
                let company_name = form_data.get("company_name") || "";
                let mobile = form_data.get("mobile");
                let address_line_1 = form_data.get("address_line_1");
                let address_line_2 = form_data.get("address_line_2") || "";
                let area = form_data.get("area") || "";
                let active = Number(form_data.get("active")) || 0;
                let time = moment().format("YYYY-MM-DD hh:mm:ss");
                let customer_row = {
                    name:name,
                    company_name:company_name,
                    email:email,
                    mobile:mobile,
                    address_line_1:address_line_1,
                    address_line_2:address_line_2,
                    area:area,
                    active:active,
                    edited: 1

                };
                connection.select({
                    from:"customer_vendors",
                    where:{
                        user_id:user_id,
                    }
                }).then(function (results) {
                    if (results.length){
                        let before_user_info = results[0];
                        if (before_user_info.new_added){
                            customer_row.edited = 0;
                        }
                        connection.update({
                            in:"customer_vendors",
                            set:customer_row,
                            where:{
                                user_id:user_id,
                            }
                        }).then(function (updated_rows) {
                            if (updated_rows){
                                return_object.member_id = member_id;
                                return_object.status = 1;
                                call_back(return_object);
                            }
                            else{
                                return_object.errors.push("User info not update");
                                call_back(return_object);
                            }
                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        })
                    }
                    else{
                        return_object.errors.push("User info found");
                        call_back(return_object);
                    }
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });




            }
            else if (just_name_of_request === "add_item_unit"){
                let item_id = form_data.get("item_id");
                let unit_amount = Number(form_data.get("unit_amount"));
                let unit_name = form_data.get("unit_name");
                // get last unit id
                connection.select({
                    from:"item_units",
                    order:{
                        by:"id",
                        type:"desc"
                    }
                }).then(function (result) {
                    let last_unit_id = 0;
                    if (result.length){
                        last_unit_id = result[0].id;
                    }
                    let time = moment().format("YYYY-MM-DD hh:mm:ss");
                    let new_unit_row = {
                        id:last_unit_id + 1,
                        unit_name:unit_name,
                        unit_amount:unit_amount,
                        time:time,
                        active: 1,
                        item_id:item_id,
                        new_added: 1,
                        edited: 0,
                        deleted: 0,
                    };
                    connection.insert({
                        into:"item_units",
                        values:[new_unit_row]
                    }).then(function (inserted_rows) {
                        if (inserted_rows){
                            return_object.messages.push("New unit saved");
                            return_object.data = new_unit_row;
                            return_object.status = 1;
                            call_back(return_object);
                        }
                        else{
                            return_object.errors.push("New unit not insert");
                            call_back(return_object);
                        }
                    }).catch(function (error) {
                        return_object.errors.push(error.message);
                        call_back(return_object);
                    });
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                })

            }
            else if (just_name_of_request === "add_category"){
                let category_name = form_data.get("name");
                let parent_id = Number(form_data.get("parent_id"));
                // get last unit id
                connection.select({
                    from:"categories",
                    order:{
                        by:"id",
                        type:"desc"
                    }
                }).then(function (result) {
                    let last_category_id = 0;
                    if (result.length){
                        last_category_id = result[0].id;
                    }
                    let time = moment().format("YYYY-MM-DD hh:mm:ss");
                    let new_category_row = {
                        id:last_category_id + 1,
                        name:category_name,
                        parent_id:parent_id,
                        time:time,
                        active: 1,
                        new_added: 1,
                        edited: 0,
                        deleted: 0,
                    };
                    connection.insert({
                        into:"categories",
                        values:[new_category_row]
                    }).then(function (inserted_rows) {
                        if (inserted_rows){
                            return_object.messages.push("New category saved");
                            return_object.data = {
                                key:new_category_row.id,
                                title: category_name + ' <i class="material-icons delete" data-id="'+new_category_row.id+'" data-uk-tooltip="" title="Delete">delete_forever</i>'
                            };
                            return_object.status = 1;
                            call_back(return_object);
                        }
                        else{
                            return_object.errors.push("New category not insert");
                            call_back(return_object);
                        }
                    }).catch(function (error) {
                        return_object.errors.push(error.message);
                        call_back(return_object);
                    });
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                })

            }
            else if (just_name_of_request === "add_tag"){
                let $rootScope = $scope.rootScope;
                let tag_type;
                if (parameters[0] !== undefined){
                    tag_type  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }

                let tags = form_data.get("tags") || "";
                let list_of_tags = tags.split(",");

                // get last tag id
                connection.select({
                    from:"tags",
                    order:{
                        by:"id",
                        type:"desc"
                    }
                }).then(function (result) {
                    let last_tag_id = 0;
                    if (result.length){
                        last_tag_id = result[0].id;
                    }
                    let next_tag_id = last_tag_id;
                    let tags_entries = [];
                    for(let tag of list_of_tags){
                        next_tag_id++;
                        tags_entries.push({
                            id:next_tag_id,
                            tag:tag,
                            type:tag_type,
                            active: 1,
                            new_added: 1,
                            edited: 0,
                            deleted: 0,
                        });
                    }

                    connection.insert({
                        into:"tags",
                        values:tags_entries
                    }).then(function (inserted_rows) {
                        if (inserted_rows){
                            return_object.messages.push("New tag saved");
                            return_object.data = tags_entries;
                            return_object.status = 1;
                            call_back(return_object);
                        }
                        else{
                            return_object.errors.push("New tag not insert");
                            call_back(return_object);
                        }
                    }).catch(function (error) {
                        return_object.errors.push(error.message);
                        call_back(return_object);
                    });
                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                })

            }
            else if (just_name_of_request === "customer_vendor_info"){
                let user_id;
                let member_id_type = false;
                if (parameters[0] !== undefined){
                    user_id  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }
                if (parameters[1] !== undefined){
                    let member_type  = Models.rtrim(Models.ltrim(parameters[1],"'"),"'");
                    if (member_type == "true"){
                        member_id_type = true;
                    }
                }

                let where = {
                    user_id:user_id
                };
                if (member_id_type){
                    where = {
                        member_id:user_id
                    };
                }

                /// last customer id
                connection.select({
                    from:"customer_vendors",
                    where:where
                }).then(function (result) {
                    if (result.length){
                        return_object = result[0];
                        // user area
                        connection.select({
                            from:"tags",
                            where:{
                                id:Number(return_object.area)
                            }
                        }).then(function (result) {
                            if (result.length){
                                return_object.area_name = result[0].tag;
                            }

                            call_back(return_object);
                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });
                    }
                    else{
                        return_object.errors.push("User info not found");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "item_info"){
                let item_id;
                if (parameters[0] !== undefined){
                    item_id  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }
                let join_logic_1 = {
                    table1:{
                        table:"items",
                        column:"category",
                        where:{
                            item_id:item_id,
                        }
                    },
                    join:'left',
                    table2:{
                        table:'categories',
                        column:'id'
                    },
                    nextJoin: {
                        table: "items",
                        column: "default_unit_id"
                    }

                };
                let join_logic_2 = {
                    table1:join_logic_1,
                    join:'left',
                    table2:{
                        table:'item_units',
                        column:'id'
                    },

                };

                let query = {
                    from:join_logic_2,
                };


                connection.select(query).then(function (result) {
                    if (result.length){
                        let item_info = result[0].items;
                        let category_info = result[0].categories;
                        let unit_info = result[0].item_units;
                        item_info.category_name = "Uncategorized";
                        if (category_info){
                            item_info.category_name = category_info.name;
                        }
                        if (unit_info){
                            item_info.default_unit_name = unit_info.unit_name;
                        }
                        call_back(item_info);
                    }
                    else{
                        return_object.errors.push("Item info not found");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "deleter"){
                let collection_name,id;
                if (parameters[0] !== undefined){
                    collection_name  = Models.rtrim(Models.ltrim(parameters[0],"'"),"'");
                }
                if (parameters[1] !== undefined){
                    id = Number(Models.rtrim(Models.ltrim(parameters[1],"'"),"'"));
                }
                let query = {
                    in:collection_name,
                    set:{
                        active: 2,
                        deleted: 1
                    },
                    where:{
                        id:id
                    }
                };
                connection.update(query).then(function (updated_rows) {
                    if (updated_rows){
                        return_object.status = 1;
                        return_object.id = id;
                        return_object.table_name = collection_name;
                        call_back(return_object);
                    }
                    else{
                        return_object.errors.push("Delete failed");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "tags_deleter"){
                let tags = form_data.get("tags") || "";
                let tag_ids_split = tags.split(",");
                let tag_ids = [];
                for (let id of tag_ids_split){
                    tag_ids.push(id);
                }
                let query = {
                    in:"tags",
                    set:{
                        active: 2,
                        deleted: 1
                    },
                    where:{
                        id:{
                            in:tag_ids
                        }
                    }
                };
                connection.update(query).then(function (updated_rows) {
                    if (updated_rows){
                        return_object.status = 1;
                        call_back(return_object);
                    }
                    else{
                        return_object.errors.push("Delete failed");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });

            }
            else if (just_name_of_request === "edit_item_unit"){
                let unit_amount = Number(form_data.get("unit_amount"));
                let unit_name = form_data.get("unit_name");
                let unit_id = Number(form_data.get("unit_id"));
                let item_id = form_data.get("item_id");

                let query = {
                    in:"item_units",
                    set:{
                        unit_amount:unit_amount,
                        unit_name:unit_name,
                        edited: 1
                    },
                    where:{
                        id:unit_id,
                        item_id:item_id,
                    }
                };

                connection.select({
                    from:"item_units",
                    where:{
                        id:unit_id
                    }
                }).then(function (results) {
                    if (results.length){
                        /// offline new added item unit is can't edited
                        let before_item_info = results[0];
                        if (before_item_info.new_added){
                            query.set.edited = 0;
                        }
                        connection.update(query).then(function (updated_rows) {
                            if (updated_rows){
                                let collection_name = 'item_units';
                                return_object.status = 1;
                                return_object.id = id;
                                return_object.table_name = collection_name;
                                call_back(return_object);
                            }
                            else{
                                return_object.errors.push("Changed has been saved");
                                call_back(return_object);
                            }

                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });
                    }
                    else{
                        return_object.errors.push('Item info not found');
                        call_back(return_object);
                    }
                }).catch(function () {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                });



            }
            else if (just_name_of_request === "edit_item"){
                let $rootScope = $scope.rootScope;
                let item_name = form_data.get("item_name");
                let selling_price = Number(form_data.get("selling_price"));
                let purchase_price = Number(form_data.get("purchase_price"));
                let offer_price = Number(form_data.get("offer_price"));
                let item_unit = form_data.get("item_unit");
                let code = form_data.get("code");
                let barcode = form_data.get("barcode");
                let notification_amount = Number(form_data.get("notification_amount"));
                let notification_switch = Number(form_data.get("notification_switch"));
                let for_sale = Number(form_data.get("for_sale"));
                let for_purchase = Number(form_data.get("for_purchase"));
                let stock_trace = Number(form_data.get("stock_trace"));
                let active = Number(form_data.get("active"));
                let category = Number(form_data.get("category"));
                let vat_type = form_data.get("vat_type");
                let item_id = form_data.get("item_id");
                let default_unit_id = Number(form_data.get("default_unit_id"));
                let vat_amount = Number(form_data.get("vat_amount"));
                let sale_commission_amount = Number(form_data.get("sale_commission_amount"));
                let purchase_commission_amount = Number(form_data.get("purchase_commission_amount"));
                let sale_labor_cost_amount = Number(form_data.get("sale_labor_cost_amount"));
                let purchase_labor_cost_amount = Number(form_data.get("purchase_labor_cost_amount"));
                let sale_labor_cost_type = form_data.get("sale_labor_cost_type");
                let purchase_labor_cost_type = form_data.get("purchase_labor_cost_type");
                let sale_commission_type = form_data.get("sale_commission_type");
                let purchase_commission_type = form_data.get("purchase_commission_type");
                let tax_account_id = form_data.get("account_id");
                Models.sales_tax_account_id($rootScope,vat_type,vat_amount,tax_account_id,function (tax_account_id) {
                    let item_row = {
                        branch_id:null,
                        name:item_name,
                        code:code,
                        category:category,
                        selling_price:selling_price,
                        purchase_price:purchase_price,
                        offer_price:offer_price,
                        notification_switch:notification_switch,
                        notification_amount:notification_amount,
                        vat_type:vat_type,
                        vat_amount:vat_amount,
                        sale_labor_cost_type:sale_labor_cost_type,
                        sale_labor_cost_amount:sale_labor_cost_amount,
                        purchase_labor_cost_type:purchase_labor_cost_type,
                        purchase_labor_cost_amount:purchase_labor_cost_amount,
                        sale_commission_type:sale_commission_type,
                        sale_commission_amount:sale_commission_amount,
                        purchase_commission_type:purchase_commission_type,
                        purchase_commission_amount:purchase_commission_amount,
                        for_sale:for_sale,
                        for_purchase:for_purchase,
                        stock_trace:stock_trace,
                        tax_account_id:tax_account_id.toString(),
                        edited:1
                    };


                    connection.select({
                        from:"items",
                        where:{
                            item_id:item_id
                        }
                    }).then(function (results) {
                        if (results.length){
                            /// offline new added item is can't edited
                            let before_item_info = results[0];
                            if (before_item_info.new_added){
                                item_row.edited = 0;
                            }
                            let query = {
                                in:"items",
                                set:item_row,
                                where:{
                                    item_id:item_id,
                                }
                            };
                            connection.update(query).then(function (updated_rows) {
                                if (updated_rows){
                                    return_object.messages.push("Changed has been saved");
                                    /// change default unit name
                                    connection.update({
                                        in:"item_units",
                                        where:{
                                            id:default_unit_id,
                                            new_added:{
                                                "!=":1
                                            }
                                        },
                                        set:{
                                            unit_name:item_unit,
                                            edited:1
                                        }
                                    }).then(function (updated_rows) {
                                        if (updated_rows){
                                            return_object.status = 1;
                                            return_object.item_id = item_id;
                                            call_back(return_object);
                                        }
                                        else{
                                            return_object.errors.push("Unit name not changed");
                                            call_back(return_object);
                                        }
                                    }).catch(function (error) {
                                        return_object.errors.push(error.message);
                                        call_back(return_object);
                                    });

                                }
                                else{
                                    return_object.errors.push("Item info not changed");
                                    call_back(return_object);
                                }

                            }).catch(function (error) {
                                return_object.errors.push(error.message);
                                call_back(return_object);
                            });
                        }
                        else{
                            return_object.errors.push('Item info not found');
                            call_back(return_object);
                        }
                    }).catch(function () {
                        return_object.errors.push(error.message);
                        call_back(return_object);
                    });

                });



            }
            else if (just_name_of_request === "add_item"){
                let $rootScope = $scope.rootScope;
                let item_name = form_data.get("item_name");
                let selling_price = Number(form_data.get("selling_price"));
                let purchase_price = Number(form_data.get("purchase_price"));
                let offer_price = Number(form_data.get("offer_price"));
                let item_unit = form_data.get("item_unit");
                let code = form_data.get("code");
                let barcode = form_data.get("barcode");
                let notification_amount = Number(form_data.get("notification_amount"));
                let notification_switch = Number(form_data.get("notification_switch"));
                let for_sale = Number(form_data.get("for_sale"));
                let for_purchase = Number(form_data.get("for_purchase"));
                let stock_trace = Number(form_data.get("stock_trace"));
                let active = Number(form_data.get("active"));
                let first_in_first_out = Number(form_data.get("first_in_first_out"));
                let average_price_day = Number(form_data.get("average_price_day"));
                let category = Number(form_data.get("category"));
                let vat_type = form_data.get("vat_type");
                let item_id = form_data.get("item_id");
                let default_unit_id = Number(form_data.get("default_unit_id"));
                let vat_amount = Number(form_data.get("vat_amount"));
                let sale_commission_amount = Number(form_data.get("sale_commission_amount"));
                let purchase_commission_amount = Number(form_data.get("purchase_commission_amount"));
                let sale_labor_cost_amount = Number(form_data.get("sale_labor_cost_amount"));
                let purchase_labor_cost_amount = Number(form_data.get("purchase_labor_cost_amount"));
                let sale_labor_cost_type = form_data.get("sale_labor_cost_type");
                let purchase_labor_cost_type = form_data.get("purchase_labor_cost_type");
                let sale_commission_type = form_data.get("sale_commission_type");
                let purchase_commission_type = form_data.get("purchase_commission_type");
                let tax_account_id = form_data.get("account_id");
                if (!first_in_first_out && !average_price_day){
                    return_object.messages.push("Average price day minimum 1 required");
                    call_back(return_object);
                }

                Models.sales_tax_account_id($rootScope,vat_type,vat_amount,tax_account_id,function (tax_account_id) {
                    // get  user info
                    Models.user_device_and_row_id($rootScope,function (user_info) {
                        let user_row_id = user_info.logged_user_row_id;
                        let device = user_info.device;
                        // item id
                        Models.id_maker($rootScope,"item",user_row_id,device,"",function (item_id) {
                            // get last item row id in items collection
                            connection.select({
                                from:"items",
                                order:{
                                    by:"id",
                                    type:"desc"
                                }
                            }).then(function (result) {
                                let last_item_id = 0;
                                if (result.length){
                                    last_item_id = result[0].id;
                                }
                                let time = moment().format("YYYY-MM-DD hh:mm:ss");

                                let item_row = {
                                    id:last_item_id + 1,
                                    branch_id:null,
                                    item_id:item_id,
                                    name:item_name,
                                    code:code,
                                    category:category,
                                    selling_price:selling_price,
                                    purchase_price:purchase_price,
                                    offer_price:offer_price,
                                    barcode:"",
                                    image:"static/app/assets/img/default/item.png",
                                    notification_switch:notification_switch,
                                    notification_amount:notification_amount,
                                    vat_type:vat_type,
                                    vat_amount:vat_amount,
                                    sale_labor_cost_type:sale_labor_cost_type,
                                    sale_labor_cost_amount:sale_labor_cost_amount,
                                    purchase_labor_cost_type:purchase_labor_cost_type,
                                    purchase_labor_cost_amount:purchase_labor_cost_amount,
                                    sale_commission_type:sale_commission_type,
                                    sale_commission_amount:sale_commission_amount,
                                    purchase_commission_type:purchase_commission_type,
                                    purchase_commission_amount:purchase_commission_amount,
                                    default_unit_id:0,
                                    preview_unit_id:0,
                                    active: 1,
                                    time:time,
                                    for_sale:for_sale,
                                    for_purchase:for_purchase,
                                    stock_trace:stock_trace,
                                    tax_account_id:tax_account_id.toString(),
                                    first_in_first_out:first_in_first_out,
                                    average_price_day:average_price_day,
                                    new_added:1,
                                    edited:0,
                                    deleted:0,
                                };
                                /// make a unit of this item
                                connection.select({
                                    from:"item_units",
                                    order:{
                                        by:"id",
                                        type:"desc"
                                    }
                                }).then(function (result) {
                                    let last_unit_id = 0;
                                    if (result.length){
                                        last_unit_id = result[0].id;
                                    }
                                    let unit_row = {
                                        id:last_unit_id + 1,
                                        unit_name: item_unit,
                                        unit_amount: 1,
                                        time:time,
                                        active: 1,
                                        item_id:item_id,
                                        new_added:1,
                                        edited:0,
                                        deleted:0,
                                    };
                                    item_row.default_unit_id = last_unit_id + 1;
                                    item_row.preview_unit_id = last_unit_id + 1;

                                    // insert item row
                                    connection.insert({
                                        into:"items",
                                        values:[item_row]
                                    }).then(function (inserted_rows) {
                                        if (inserted_rows){
                                            /// insert unit row
                                            connection.insert({
                                                into:"item_units",
                                                values:[unit_row]
                                            }).then(function (inserted_rows) {
                                                if (inserted_rows){
                                                    // get last branch items id
                                                    connection.select({
                                                        from:"branch_items",
                                                        order:{
                                                            by:"id",
                                                            type:"desc"
                                                        }
                                                    }).then(function (result) {
                                                        let last_branch_item_id = 0;
                                                        if (result.length){
                                                            last_branch_item_id = result[0].id;
                                                        }
                                                        /// add branch item automatic
                                                        let branch_item_row = {
                                                            item_id:item_id,
                                                            branch_id:Models.logged_branch_id($rootScope),
                                                            stock: 0,
                                                            time:time,
                                                            active: 1,
                                                            average_rate: 0,
                                                            id:last_branch_item_id + 1,
                                                            new_added:1,
                                                            edited:0,
                                                            deleted:0,
                                                        };
                                                        connection.insert({
                                                            into:"branch_items",
                                                            values:[branch_item_row]
                                                        }).then(function (inserted_rows) {
                                                            if (inserted_rows){
                                                                return_object.status = 1;
                                                                return_object.item_id = item_id;
                                                                return_object.messages.push("New item saved");
                                                                call_back(return_object);
                                                            }
                                                        }).catch(function (error) {
                                                            return_object.errors.push(error.message);
                                                            call_back(return_object);
                                                        });

                                                    }).catch(function (error) {
                                                        return_object.errors.push(error.message);
                                                        call_back(return_object);
                                                    });

                                                }
                                                else{
                                                    return_object.errors.push("Item unit data not insert");
                                                    call_back(return_object);
                                                }
                                            }).catch(function (error) {
                                                return_object.errors.push(error.message);
                                                call_back(return_object);
                                            });
                                        }
                                        else{
                                            return_object.errors.push("Item data not insert");
                                            call_back(return_object);
                                        }
                                    }).catch(function (error) {
                                        return_object.errors.push(error.message);
                                        call_back(return_object);
                                    })
                                }).catch(function (error) {
                                    return_object.errors.push(error.message);
                                    call_back(return_object);
                                });

                            }).catch(function (error) {
                                return_object.errors.push(error.message);
                                call_back(return_object);
                            });

                        });
                    });
                });



            }

            else{
                console.log(just_name_of_request);
                return_object.messages.push("This request only allow for online mode.");
                call_back(return_object);
            }

        }
    }
    else{
        return_object.errors.push("Request name undefined");
        call_back(return_object);
    }

};
Models.offline_payment = function(connection,form_data,$scope,call_back){
    let return_object = {
        status:0,
        messages:[],
        errors:[],
    };
    let document_row_id  = Number(form_data.get("document_row_id"));
    let amount = Number(form_data.get("amount"));
    let bank_id = form_data.get("bank_id");
    let bank_type = form_data.get("bank_type");
    let payment_mode = form_data.get("payment_mode");
    let check_date = form_data.get("check_date");
    let transaction_number = form_data.get("transaction_number");
    let note = form_data.get("note");
    let to_bank_id = form_data.get("to_bank_id");

    connection.select({
        from:"documents",
        where:{
            id:document_row_id,
        }
    }).then(function (result) {
        if (result.length){
            let document_id = result[0].document_id;
            Models.offline_get_document(connection,document_id,function (document_info) {
                if (document_info.id !== undefined){
                    let total_paid_amount = document_info.total_paid_amount;
                    let total_return_amount = document_info.total_return_amount;
                    let net_payable_amount = document_info.net_payable_amount;
                    total_paid_amount += total_return_amount;
                    let payment_amount = net_payable_amount - total_paid_amount;
                    let receiver_id = document_info.receiver_id;
                    // auto payment confirmation balance of user
                    function balance_confirmation(call_back) {
                        if (payment_mode === "self"){
                            connection.select({
                                from:"customer_vendors",
                                where:{
                                    user_id:receiver_id
                                }
                            }).then(function (result) {
                                if (result.length){
                                    let balance = result[0].balance;
                                    if (balance >= amount){
                                        call_back(1,"");
                                    }
                                    else{
                                        call_back(0,"Insufficient balance and not more than "+balance);
                                    }
                                }
                                else{
                                    call_back(0,"User not found");
                                }
                            }).catch(function (error) {
                                call_back(0,error.message);
                            });
                        }
                        else{
                            call_back(1,"");
                        }

                    }
                    balance_confirmation(function (status,message) {
                        if(status){
                            if(amount > payment_amount){
                                return_object.messages.push("Amount not more than "+payment_amount);
                                call_back(return_object);
                            }
                            else if(amount <= 0){
                                return_object.messages.push("Amount not less than 0");
                                call_back(return_object);
                            }
                            else{
                                /// get last payment request id
                                connection.select({
                                    from:"payment_requests",
                                    order:{
                                        by:"id",
                                        type:"desc"
                                    }
                                }).then(function (result) {
                                    let time = moment().format("YYYY-MM-DD hh:mm:ss");
                                    let date = moment().format("YYYY-MM-DD");
                                    let last_payment_request_id = 0;
                                    if (result.length){
                                        last_payment_request_id = result[0].id;
                                    }
                                    let $rootScope = $scope.rootScope;
                                    let logged_user_id = Models.logged_user_id($rootScope);
                                    let payment_request_row = {
                                        id:last_payment_request_id + 1,
                                        user_id:logged_user_id,
                                        document_row_id:document_row_id,
                                        bank_id:bank_id,
                                        amount:amount,
                                        check_date:check_date,
                                        transaction_number:transaction_number,
                                        note:note,
                                        active:1,
                                        time:time,
                                        payment_mode:payment_mode,
                                        to_bank_id:to_bank_id,
                                        reconciliation_payment:0,
                                        new_added:1,
                                        edited:0,
                                        deleted:0,
                                    };
                                    /// make a payment document
                                    Models.user_device_and_row_id($rootScope,function (user_info) {
                                        let device = user_info.device;
                                        let user_row_id = user_info.logged_user_row_id;
                                        /// get a new document id for payment
                                        Models.document_id_maker($rootScope,"invoice","cash_memo",user_row_id,device,function (document_id) {
                                            // get document member id for payment
                                            Models.document_member_id_maker($rootScope,"invoice","cash_memo",user_row_id,device,function (document_member_id) {
                                                /// get last document id
                                                connection.select({
                                                    from:"documents",
                                                    order:{
                                                        by:"id",
                                                        type:"desc"
                                                    }
                                                }).then(function (result) {
                                                    let last_document_id = 0;
                                                    if (result.length){
                                                        last_document_id = result[0].id;
                                                    }
                                                    let document_row = {
                                                        id:last_document_id + 1,
                                                        branch_id:Models.logged_branch_id($rootScope),
                                                        document_id:document_id,
                                                        member_id:document_member_id,
                                                        type:"invoice",
                                                        type_option:"cash_memo",
                                                        time:time,
                                                        active: 1,
                                                        authorization_status: 0,
                                                        payment_status:"unpaid",
                                                        new_added: 1,
                                                        edited: 0,
                                                        deleted: 0,
                                                    };

                                                    /// get last payment id
                                                    connection.select({
                                                        from:"payments",
                                                        order:{
                                                            by:"id",
                                                            type:"desc"
                                                        }
                                                    }).then(function (result) {
                                                        let last_payment_id = 0;
                                                        if (result.length){
                                                            last_payment_id = result[0].id;
                                                        }
                                                        let payment_row = {
                                                            id:last_payment_id + 1,
                                                            user_id:logged_user_id,
                                                            document_row_id:last_document_id + 1,
                                                            request_row_id: last_payment_request_id + 1,
                                                            active: 1,
                                                            time:time,
                                                            new_added: 1,
                                                            edited: 0,
                                                            deleted: 0,
                                                        };


                                                        /// insert all data

                                                        //insert payment request row
                                                        connection.insert({
                                                            into:"payment_requests",
                                                            values:[payment_request_row]
                                                        }).then(function (inserted_rows) {
                                                            if (inserted_rows){
                                                                connection.insert({
                                                                    into:"documents",
                                                                    values:[document_row]
                                                                }).then(function (inserted_rows) {
                                                                    if (inserted_rows){
                                                                        connection.insert({
                                                                            into:"payments",
                                                                            values:[payment_row]
                                                                        }).then(function (inserted_rows) {
                                                                            if (inserted_rows){
                                                                                // adjust invoice information
                                                                                connection.select({
                                                                                    from:"payment_requests",
                                                                                    where:{
                                                                                        document_row_id:document_row_id
                                                                                    }
                                                                                }).then(function (result) {
                                                                                    let payment_modes = [];
                                                                                    for(let item of result){
                                                                                        payment_modes.push(Models.readable_text(item.payment_mode));
                                                                                    }
                                                                                    payment_modes = Models.unique_array(payment_modes);
                                                                                    payment_modes = payment_modes.join(", ");

                                                                                    // update total paid amount of invoice and update payment modes
                                                                                    connection.update({
                                                                                        in:"invoice_bills",
                                                                                        set:{
                                                                                            total_paid_amount:{
                                                                                                "+":amount
                                                                                            },
                                                                                            payment_modes:payment_modes
                                                                                        },
                                                                                        where:{
                                                                                            document_row_id:document_row_id
                                                                                        }
                                                                                    }).then(function (update_rows) {
                                                                                        if(update_rows){
                                                                                            /// assign payment status
                                                                                            connection.select({
                                                                                                from:"invoice_bills",
                                                                                                where:{
                                                                                                    document_row_id:document_row_id
                                                                                                }
                                                                                            }).then(function (result) {
                                                                                                if (result.length){
                                                                                                    let simple_document_info = result[0];
                                                                                                    let total_paid_amount = simple_document_info.total_paid_amount;
                                                                                                    let net_payable_amount = simple_document_info.net_payable_amount;
                                                                                                    let total_return_amount = simple_document_info.total_return_amount;
                                                                                                    total_paid_amount += total_return_amount;
                                                                                                    let payment_status = "unpaid";
                                                                                                    if (total_paid_amount < net_payable_amount && total_paid_amount != 0){
                                                                                                        payment_status = "partial_paid";
                                                                                                    }
                                                                                                    else if(total_paid_amount >= net_payable_amount){
                                                                                                        payment_status = "paid";
                                                                                                    }
                                                                                                    else if (total_paid_amount == 0){
                                                                                                        payment_status = "unpaid";
                                                                                                    }

                                                                                                    connection.update({
                                                                                                        in:"documents",
                                                                                                        where:{
                                                                                                            id:document_row_id
                                                                                                        },
                                                                                                        set:{
                                                                                                            payment_status:payment_status
                                                                                                        }
                                                                                                    }).then(function (updated_rows) {
                                                                                                        if (updated_rows){
                                                                                                            /// adjust user balance
                                                                                                            return_object.payment_status = payment_status;
                                                                                                            if (payment_mode === "auto_payment"){
                                                                                                                let receiver_id = simple_document_info.receiver_id;
                                                                                                                connection.update({
                                                                                                                    in:"customer_vendors",
                                                                                                                    set:{
                                                                                                                        balance:{
                                                                                                                            "-":amount
                                                                                                                        }
                                                                                                                    },
                                                                                                                    where:{
                                                                                                                        user_id:receiver_id
                                                                                                                    }
                                                                                                                }).then(function (updated_rows) {
                                                                                                                    if (updated_rows){
                                                                                                                        return_object.status = 1;
                                                                                                                        return_object.messages.push("Payment done");
                                                                                                                        call_back(return_object);
                                                                                                                    }
                                                                                                                    else{
                                                                                                                        return_object.error.push("User balance not updated");
                                                                                                                        call_back(return_object);
                                                                                                                    }
                                                                                                                }).catch(function (error) {
                                                                                                                    return_object.errors.push(error.message);
                                                                                                                    call_back(return_object);
                                                                                                                });
                                                                                                            }
                                                                                                            else{
                                                                                                                return_object.status = 1;
                                                                                                                return_object.messages.push("Payment done");
                                                                                                                call_back(return_object);
                                                                                                            }
                                                                                                        }
                                                                                                        else{
                                                                                                            return_object.error.push("Payment status not changed");
                                                                                                            call_back(return_object);
                                                                                                        }
                                                                                                    }).catch(function (error) {
                                                                                                        return_object.errors.push(error.message);
                                                                                                        call_back(return_object);
                                                                                                    })
                                                                                                }
                                                                                                else{
                                                                                                    return_object.error.push("Document info not found");
                                                                                                    call_back(return_object);
                                                                                                }
                                                                                            }).catch(function (error) {
                                                                                                return_object.errors.push(error.message);
                                                                                                call_back(return_object);
                                                                                            });
                                                                                        }
                                                                                        else{
                                                                                            return_object.error.push("Document info not updates");
                                                                                            call_back(return_object);
                                                                                        }
                                                                                    }).catch(function (error) {
                                                                                        return_object.errors.push(error.message);
                                                                                        call_back(return_object);
                                                                                    })


                                                                                }).catch(function (error) {
                                                                                    return_object.errors.push(error.message);
                                                                                    call_back(return_object);
                                                                                });



                                                                            }
                                                                            else{
                                                                                return_object.error.push("Payments data not insert");
                                                                                call_back(return_object);
                                                                            }
                                                                        }).catch(function (error) {
                                                                            return_object.errors.push(error.message);
                                                                            call_back(return_object);
                                                                        });
                                                                    }
                                                                    else{
                                                                        return_object.error.push("Document data not insert");
                                                                        call_back(return_object);
                                                                    }
                                                                }).catch(function (error) {
                                                                    return_object.errors.push(error.message);
                                                                    call_back(return_object);
                                                                });
                                                            }
                                                            else{
                                                                return_object.error.push("Payment request data not insert");
                                                                call_back(return_object);
                                                            }
                                                        }).catch(function (error) {
                                                            return_object.errors.push(error.message);
                                                            call_back(return_object);
                                                        });

                                                    }).catch(function (error) {
                                                        return_object.errors.push(error.message);
                                                        call_back(return_object);
                                                    });

                                                }).catch(function (error) {
                                                    return_object.errors.push(error.message);
                                                    call_back(return_object);
                                                });


                                            });
                                        });
                                    });


                                }).catch(function (error) {
                                    return_object.errors.push(error.message);
                                    call_back(return_object);
                                });

                            }
                        }
                        else{
                            return_object.messages.push(message);
                            call_back(return_object);
                        }
                    });


                }
                else{
                    return_object.errors.push("Document info not found");
                    call_back(return_object);
                }
            });
        }
        else{
            return_object.errors.push("Document row not found");
            call_back(return_object);
        }
    }).catch(function (error) {
        return_object.errors.push(error.message);
        call_back(return_object);
    });
};

Models.offline_add_invoice_bill = function(connection,$scope,call_back,pos=false,just_calculation=false){
    let $rootScope = $scope.rootScope;
    let return_object = {
        status:0,
        messages:[],
        errors:[],
    };

    /// stock check
    let items = [];
    if (pos){
        items = $scope.cart;
    }
    let calculation_data = Models.invoice_bill_calculation($scope,pos,items,true);
    let invoice_info = calculation_data.calculation();
    if (just_calculation){
        call_back(invoice_info);
        return true;
    }


    let item_ids = [];
    for (let item of invoice_info.items_for_offline){
        item_ids.push(item.item_id);
    }

    let join_logic_1 = {
        table1:{
            table:"items",
            column:"item_id",
            where:{
                item_id:{
                    in:item_ids
                }
            }
        },
        join:'inner',
        table2:{
            table:'branch_items',
            column:'item_id'
        },

    };

    let query = {
        from:join_logic_1,
    };

    connection.select(query).then(function (result) {

        // last updates of branch items stock
        connection.select({
            from:"item_units",
            where:{
                item_id:{
                    in:item_ids
                }
            }
        }).then(function (units) {
            let items = [];
            for (let item of result){
                let new_item = item.branch_items;
                let item_info = item.items;
                new_item.image = "static/app/assets/img/default/item.png";
                new_item.notification_switch = item_info.notification_switch;
                new_item.notification_amount = item_info.notification_amount;
                new_item.name = item_info.name;
                let item_id = new_item.item_id;
                let filter_units = Models.filter_in_array(units,{item_id:item_id},true);
                new_item.units = filter_units;
                let default_unit = Models.filter_in_array(filter_units,{id:item_info.default_unit_id});
                if (default_unit){
                    new_item.unit_name = default_unit.unit_name;
                }
                items.push(new_item);
            }
            let i = 1;
            for(let line_item of invoice_info.items_for_offline){
                let sl = i;
                let item_id = line_item.item_id;
                let filter = Models.filter_in_array(items,{item_id:item_id});
                if (filter){
                    let stock = filter.stock;
                    if (stock < line_item.flat_quantity){
                        return_object.messages.push("Stock out and not more than "+stock+ " "+filter.unit_name);
                    }
                }
                else{
                    return_object.errors.push(i + " Item not found in offline");
                }
                i++;
            }
            if (return_object.messages.length || return_object.errors.length){
                call_back(return_object);
            }
            else{
                Models.user_device_and_row_id($rootScope,function (user_info) {
                    /// last invoice bill id
                    connection.select({
                        from:"invoice_bills",
                        limit: 1,
                        order:{
                            by: "id",
                            type:"desc"
                        }
                    }).then(function (result) {
                        let last_invoice_bill_id = 0;
                        if (result.length){
                            last_invoice_bill_id = result[0].id;
                        }
                        // last invoice bill items
                        connection.select({
                            from:"invoice_bill_items",
                            limit: 1,
                            order:{
                                by: "id",
                                type:"desc"
                            }
                        }).then(function (result) {
                            let last_invoice_bill_item_id = 0;
                            if (result.length){
                                last_invoice_bill_item_id = result[0].id;
                            }
                            /// last document id in documents collection
                            connection.select({
                                from:"documents",
                                limit: 1,
                                order:{
                                    by: "id",
                                    type:"desc"
                                }
                            }).then(function (result) {
                                let last_document_id = 0;
                                if (result.length){
                                    last_document_id = result[0].id;
                                }
                                /// last invoice creator
                                connection.select({
                                    from:"invoice_creators",
                                    limit: 1,
                                    order:{
                                        by: "id",
                                        type:"desc"
                                    }
                                }).then(function (result) {
                                    let last_invoice_creator_id = 0;
                                    if (result.length) {
                                        last_invoice_creator_id = result[0].id;
                                    }

                                    function invoice_creator_entry(last_invoice_creator_id,call_back) {

                                        /// creator existence check
                                        connection.select({
                                            from:"invoice_creators",
                                            where:{
                                                user_id:user_info.logged_user_id
                                            }
                                        }).then(function (result) {
                                            if (!result.length){
                                                /// creator info
                                                connection.select({
                                                    from:"controllers",
                                                    where:{
                                                        user_id:user_info.logged_user_id
                                                    }
                                                }).then(function (result) {
                                                    if (result.length){
                                                        let invoice_creator_row = result[0];
                                                        invoice_creator_row.id = last_invoice_creator_id + 1;
                                                        /// insert document row into database
                                                        connection.insert({
                                                            into:"invoice_creators",
                                                            values:[invoice_creator_row]
                                                        }).then(function (inserted_rows) {
                                                            if (inserted_rows){
                                                                call_back(1);
                                                            }
                                                            else{
                                                                call_back(0,"Invoice creator data not save");
                                                            }
                                                        }).catch(function (error) {
                                                            call_back(0,error.message);
                                                        });
                                                    }
                                                    else{
                                                        call_back(0,"Controller info not found");
                                                    }
                                                })

                                            }
                                            else{
                                                call_back(1);
                                            }
                                        }).catch(function (error) {
                                            call_back(0,error.message);
                                        });
                                    }

                                    /// check receiver for pos
                                    function receiver_id(call_back) {
                                        if (pos){
                                            if(!invoice_info.receiver_id){
                                                /// find no name user
                                                connection.select({
                                                    from:"customer_vendors",
                                                    where:{
                                                        name:"Noname"
                                                    }
                                                }).then(function (result) {
                                                    if (result.length){
                                                        call_back(result[0].user_id);
                                                    }
                                                    else{
                                                        call_back(0);
                                                        Models.notify("Noname user not found");
                                                    }
                                                }).catch(function (error) {
                                                    Models.notify(error.message);
                                                    call_back(0);
                                                })
                                            }
                                            else{
                                                call_back(invoice_info.receiver_id);
                                            }
                                        }
                                        else{
                                            if(!invoice_info.receiver_id){
                                                call_back(0);
                                            }
                                            else{
                                                call_back(invoice_info.receiver_id);
                                            }
                                        }
                                        return true;
                                    }
                                    receiver_id(function (receiver_id) {
                                        if (receiver_id){
                                            let user_row_id = user_info.logged_user_row_id;
                                            let device = user_info.device;
                                            let user_id = user_info.logged_user_id;
                                            // make document id
                                            Models.document_id_maker($rootScope,"invoice","cash_sale",user_row_id,device,function (document_id) {
                                                // make document member id
                                                Models.document_member_id_maker($rootScope,"invoice","cash_sale",user_row_id,device,function (document_member_id) {
                                                    let time = moment().format("YYYY-MM-DD hh:mm:ss");
                                                    let date = moment().format("YYYY-MM-DD");
                                                    let due_date = moment().add(invoice_info.due_day,"days").format("YYYY-MM-DD");
                                                    let logged_branch_id = Models.logged_branch_id($rootScope);
                                                    let document_row = {
                                                        document_id:document_id,
                                                        member_id:document_member_id,
                                                        branch_id:logged_branch_id,
                                                        type:"invoice",
                                                        type_option:"cash_sale",
                                                        time:time,
                                                        active: 1,
                                                        authorization_status: 0,
                                                        payment_status:"unpaid",
                                                        id:last_document_id + 1,
                                                        new_added: 1
                                                    };

                                                    let invoice_bill_row = {
                                                        id:last_invoice_bill_id + 1,
                                                        document_row_id:last_document_id + 1,
                                                        receiver_id:receiver_id,
                                                        grand_total:invoice_info.grand_total,
                                                        actual_total_price:invoice_info.actual_total_price,
                                                        total_vat:invoice_info.total_vat,
                                                        total_labor_cost:invoice_info.total_labor_cost,
                                                        total_transport_cost:invoice_info.total_transport_cost,
                                                        total_commission:invoice_info.total_commission,
                                                        net_payable_amount:invoice_info.net_payable_amount,
                                                        issue_date:date,
                                                        due_day:invoice_info.due_day.toString(),
                                                        due_date:due_date,
                                                        note:invoice_info.note,
                                                        discount:invoice_info.discount_amount,
                                                        discount_type:invoice_info.discount_type,
                                                        flat_discount:invoice_info.discount,
                                                        active:1,
                                                        time:time,
                                                        total_paid_amount:0,
                                                        creator_id:user_id,
                                                        total_return_amount:0,
                                                        distribution_status:0,
                                                        payment_modes:"",
                                                        bank_reconciliation:0,
                                                        bank_reconciliation_type:"",
                                                        notify_date:moment().add(7,"days").format("YYYY-MM-DD"),
                                                        item_discounts:JSON.stringify(invoice_info.item_wise_discounts),
                                                        new_added: 1
                                                    };
                                                    let invoice_bill_items = [];
                                                    let stock_updates = [];
                                                    for(let item of invoice_info.items_for_offline){
                                                        invoice_bill_items.push({
                                                            id:last_invoice_bill_item_id + 1,
                                                            document_row_id: last_document_id + 1,
                                                            item_id:item.item_id,
                                                            unit_id:Number(item.unit_id),
                                                            quantity:item.quantity,
                                                            flat_quantity:item.flat_quantity,
                                                            rate:item.rate,
                                                            line_total:item.line_total,
                                                            labor_cost:item.labor_cost,
                                                            labor_cost_amount:Number(item.labor_cost_amount),
                                                            labor_cost_type:item.labor_cost_type,
                                                            commission:item.commission,
                                                            active:1,
                                                            time:time,
                                                            commission_amount:item.commission_amount,
                                                            commission_type:item.commission_type,
                                                            vat:item.vat,
                                                            vat_amount:Number(item.vat_amount),
                                                            vat_type:item.vat_type,
                                                            grand_line_total:item.grand_line_total,
                                                            rate_per_unit:item.rate_per_unit,
                                                            distribution_amount:0,
                                                            return_quantity:0,
                                                            new_added: 1,
                                                            tax_account_id: item.tax_account_id.toString(),
                                                        });

                                                        stock_updates.push({
                                                            item_id:item.item_id,
                                                            update_amount:item.flat_quantity
                                                        });
                                                    }


                                                    /// insert document row into database
                                                    connection.insert({
                                                        into:"documents",
                                                        values:[document_row]
                                                    }).then(function (inserted_rows) {
                                                        if (inserted_rows){

                                                            // insert invoice bill row into datbase
                                                            connection.insert({
                                                                into:"invoice_bills",
                                                                values:[invoice_bill_row]
                                                            }).then(function (inserted_rows) {
                                                                if (inserted_rows){
                                                                    /// insert invoice bill items into database
                                                                    connection.insert({
                                                                        into:"invoice_bill_items",
                                                                        values:invoice_bill_items
                                                                    }).then(function (inserted_rows) {
                                                                        if (inserted_rows){
                                                                            invoice_creator_entry(last_invoice_creator_id,function (creator_entry_status,error_message) {
                                                                                if (creator_entry_status){
                                                                                    /// update stocks
                                                                                    let fns = {};
                                                                                    fns.multiple_insert = function(stock_updates,call_back){
                                                                                        let update_data = stock_updates[0];

                                                                                        connection.update({
                                                                                            in:"branch_items",
                                                                                            set:{
                                                                                                stock:{
                                                                                                    "-":Number(update_data.update_amount)
                                                                                                }
                                                                                            },
                                                                                            where:{
                                                                                                item_id:update_data.item_id
                                                                                            }
                                                                                        }).then(function () {
                                                                                            stock_updates.shift();
                                                                                            if (stock_updates.length){
                                                                                                fns.multiple_insert(stock_updates,function () {
                                                                                                    call_back(1);
                                                                                                });
                                                                                            }
                                                                                            else{
                                                                                                call_back(1);
                                                                                            }

                                                                                        }).catch(function (error) {
                                                                                            Models.notify(error.message);
                                                                                            call_back(0,error.message);
                                                                                        });
                                                                                    };

                                                                                    fns.multiple_insert(stock_updates,function (status) {
                                                                                        if (status){
                                                                                            function offline_get_simple_document(call_back){
                                                                                                let table_1_query = {
                                                                                                    table:'documents',
                                                                                                    column:'id',
                                                                                                    where:{
                                                                                                        document_id:document_id
                                                                                                    }
                                                                                                };
                                                                                                let join_login_1 = {
                                                                                                    table1:table_1_query,
                                                                                                    join:'inner',
                                                                                                    table2:{
                                                                                                        table:'invoice_bills',
                                                                                                        column:'document_row_id'
                                                                                                    },
                                                                                                    nextJoin: {
                                                                                                        table: "invoice_bills",
                                                                                                        column: "receiver_id"
                                                                                                    }
                                                                                                };
                                                                                                let join_logic_2 = {
                                                                                                    table1: join_login_1,
                                                                                                    join: 'left',
                                                                                                    table2: {
                                                                                                        table: "customer_vendors",
                                                                                                        column: "user_id"
                                                                                                    }
                                                                                                };
                                                                                                let query = {
                                                                                                    from:join_logic_2,
                                                                                                };
                                                                                                let return_object = {
                                                                                                    status: 1,
                                                                                                    messages:[],
                                                                                                    errors:[]
                                                                                                };
                                                                                                connection.select(query).then(function (result) {

                                                                                                    let results = [];
                                                                                                    for (let document of result){
                                                                                                        let new_result = document.documents;
                                                                                                        let customer_vendor = document.customer_vendors;
                                                                                                        let invoice_bill = document.invoice_bills;
                                                                                                        new_result.authorized = new_result.authorization_status;
                                                                                                        new_result.doc_time = moment(new_result.time,"YYYY-MM-DD hh:mm:ss").format("DD MMMM");
                                                                                                        new_result.receiver_name = customer_vendor.name;
                                                                                                        new_result.distribution_status = invoice_bill.distribution_status;
                                                                                                        new_result.receiver_image = "static/app/assets/img/default/profile.png";

                                                                                                        results.push(new_result)
                                                                                                    }
                                                                                                    return_object.data = results[0];
                                                                                                    return_object.net_payable_amount = invoice_info.net_payable_amount;
                                                                                                    return_object.last_updates = {
                                                                                                        note:invoice_info.note
                                                                                                    };
                                                                                                    return_object.user_wise_data = [];
                                                                                                    return_object.receiver_id = receiver_id;

                                                                                                    let item_ids = [];
                                                                                                    for (let item of stock_updates){
                                                                                                        item_ids.push(item.item_id);
                                                                                                    }

                                                                                                    let join_logic_1 = {
                                                                                                        table1:{
                                                                                                            table:"items",
                                                                                                            column:"item_id",
                                                                                                            where:{
                                                                                                                item_id:{
                                                                                                                    in:item_ids
                                                                                                                }
                                                                                                            }
                                                                                                        },
                                                                                                        join:'inner',
                                                                                                        table2:{
                                                                                                            table:'branch_items',
                                                                                                            column:'item_id'
                                                                                                        },

                                                                                                    };

                                                                                                    let query = {
                                                                                                        from:join_logic_1,
                                                                                                    };

                                                                                                    connection.select(query).then(function (result) {

                                                                                                        // last updates of branch items stock
                                                                                                        connection.select({
                                                                                                            from:"item_units",
                                                                                                            where:{
                                                                                                                item_id:{
                                                                                                                    in:item_ids
                                                                                                                }
                                                                                                            }
                                                                                                        }).then(function (units) {
                                                                                                            let items = [];
                                                                                                            for (let item of result){
                                                                                                                let new_item = item.branch_items;
                                                                                                                let item_info = item.items;
                                                                                                                new_item.image = "static/app/assets/img/default/item.png";
                                                                                                                new_item.notification_switch = item_info.notification_switch;
                                                                                                                new_item.notification_amount = item_info.notification_amount;
                                                                                                                new_item.name = item_info.name;
                                                                                                                let item_id = new_item.item_id;
                                                                                                                let filter_units = Models.filter_in_array(units,{item_id:item_id},true);
                                                                                                                new_item.units = filter_units;
                                                                                                                let default_unit = Models.filter_in_array(filter_units,{id:item_info.default_unit_id});
                                                                                                                if (default_unit){
                                                                                                                    new_item.unit_name = default_unit.unit_name;
                                                                                                                }
                                                                                                                items.push(new_item);
                                                                                                            }
                                                                                                            return_object.stock_updates = items;
                                                                                                            call_back(return_object);
                                                                                                        }).catch(function (error) {
                                                                                                            return_object.errors.push(error.message);
                                                                                                            call_back(return_object);
                                                                                                        });

                                                                                                    }).catch(function (error) {
                                                                                                        return_object.errors.push(error.message);
                                                                                                        call_back(return_object);
                                                                                                    });
                                                                                                }).catch(function (error) {
                                                                                                    return_object.errors.push(error.message);
                                                                                                    call_back(return_object);
                                                                                                });
                                                                                            };

                                                                                            if (!pos){
                                                                                                /// if user have advance balance then a auto payment true
                                                                                                connection.select({
                                                                                                    from:"customer_vendors",
                                                                                                    where:{
                                                                                                        user_id:receiver_id,
                                                                                                    }
                                                                                                }).then(function (result) {
                                                                                                    if (result.length){
                                                                                                        let user_info = result[0];
                                                                                                        let auto_payment_amount = 0;
                                                                                                        if (user_info.balance > 0){
                                                                                                            if (user_info.balance >= invoice_info.net_payable_amount){
                                                                                                                auto_payment_amount = invoice_info.net_payable_amount;
                                                                                                            }
                                                                                                            else{
                                                                                                                auto_payment_amount = user_info.balance;
                                                                                                            }

                                                                                                            function self_bank_cash(call_back){
                                                                                                                connection.select({
                                                                                                                    from:"bank_cashes",
                                                                                                                    where:{
                                                                                                                        type:"self"
                                                                                                                    }
                                                                                                                }).then(function (results) {
                                                                                                                    if (results.length){
                                                                                                                        call_back(results[0]);
                                                                                                                    }
                                                                                                                    else{
                                                                                                                        call_back(0,"Self bank cash not found");
                                                                                                                    }
                                                                                                                }).catch(function (error) {
                                                                                                                    call_back(0,error.message);
                                                                                                                });
                                                                                                            }
                                                                                                            self_bank_cash(function (bank_info,error_message) {
                                                                                                                if (bank_info){
                                                                                                                    let form_data = Models.form_data_maker("",{
                                                                                                                        document_row_id:invoice_bill_row.document_row_id,
                                                                                                                        amount:auto_payment_amount,
                                                                                                                        bank_id:bank_info.bank_id,
                                                                                                                        bank_type:"self",
                                                                                                                        payment_mode:"self",
                                                                                                                        check_date:"",
                                                                                                                        transaction_number:"",
                                                                                                                        note:"Self payment",
                                                                                                                        to_bank_id:"",
                                                                                                                    });

                                                                                                                    Models.offline_payment(connection,form_data,$scope,function (payment_return_object) {
                                                                                                                        return_object.messages.concat(payment_return_object.messages);
                                                                                                                        return_object.errors.concat(payment_return_object.errors);
                                                                                                                        offline_get_simple_document(function (return_object) {
                                                                                                                            call_back(return_object);
                                                                                                                        })
                                                                                                                    });
                                                                                                                }
                                                                                                                else{
                                                                                                                    return_object.errors.push(error_message);
                                                                                                                    call_back(return_object);
                                                                                                                }
                                                                                                            })


                                                                                                        }
                                                                                                        else{
                                                                                                            offline_get_simple_document(function (return_object) {
                                                                                                                call_back(return_object);
                                                                                                            })
                                                                                                        }
                                                                                                    }
                                                                                                    else{
                                                                                                        return_object.errors.push("Receiver info not found for auto payment");
                                                                                                        call_back(return_object);
                                                                                                    }
                                                                                                }).catch(function (error) {
                                                                                                    return_object.errors.push(error.message);
                                                                                                    call_back(return_object);
                                                                                                });
                                                                                            }
                                                                                            else{
                                                                                                offline_get_simple_document(function (return_object) {
                                                                                                    call_back(return_object);
                                                                                                });

                                                                                            }

                                                                                        }
                                                                                        else{
                                                                                            return_object.errors.push("All item stock not adjust");
                                                                                            call_back(return_object);
                                                                                        }

                                                                                    });

                                                                                }
                                                                                else{
                                                                                    return_object.errors.push(error_message);
                                                                                    call_back(return_object);
                                                                                }
                                                                            });

                                                                        }
                                                                        else{
                                                                            return_object.errors.push("Invoice bill items not insert");
                                                                            call_back(return_object);
                                                                        }
                                                                    }).catch(function (error) {
                                                                        return_object.errors.push(error.message);
                                                                        call_back(return_object);
                                                                    })
                                                                }
                                                                else{
                                                                    return_object.errors.push("Invoice bill row not insert");
                                                                    call_back(return_object);
                                                                }
                                                            }).catch(function (error) {
                                                                return_object.errors.push(error.message);
                                                                call_back(return_object);
                                                            })
                                                        }
                                                        else{
                                                            return_object.errors.push("Document row not insert");
                                                            call_back(return_object);
                                                        }
                                                    }).catch(function (error) {
                                                        return_object.errors.push(error.message);
                                                        call_back(return_object);
                                                    })
                                                })
                                            });
                                        }
                                        else{
                                            return_object.messages.push("Receiver not select");
                                            call_back(return_object);
                                        }


                                    });
                                }).catch(function (error) {
                                    return_object.errors.push(error.message);
                                    call_back(return_object);
                                });

                            }).catch(function (error) {
                                return_object.errors.push(error.message);
                                call_back(return_object);
                            });
                        })
                    })



                });
            }

        }).catch(function (error) {
            return_object.errors.push(error.message);
            call_back(return_object);
        });

    }).catch(function (error) {
        return_object.errors.push(error.message);
        call_back(return_object);
    });
    // stock check end


};

Models.offline_get_document = function(connection,document_id,call_back){
    let return_object = {
        status:0,
        messages:[],
        errors:[],
    };
    let join_logic_1 = {
        table1:{
            table:'documents',
            column:'id',
            where:{
                document_id:document_id
            }
        },
        join:'inner',
        table2:{
            table:'invoice_bills',
            column:'document_row_id'
        },
        nextJoin: {
            table: "invoice_bills",
            column: "receiver_id"
        }
    };
    let join_logic_2 = {
        table1: join_logic_1,
        join: 'inner',
        table2: {
            table: "customer_vendors",
            column: "user_id"
        },
    };


    connection.select({
        from:join_logic_2,
    }).then(function (result) {
        if (result.length){
            let expected_result = result[0];
            let document_row_id = expected_result.invoice_bills.document_row_id;
            // next join with document creators and and return document

            let join_logic_3 = {
                table1: {
                    table:"invoice_bills",
                    column:"creator_id",
                    where:{
                        document_row_id: document_row_id
                    }
                },
                join: 'inner',
                table2: {
                    table: "invoice_creators",
                    column: "user_id"
                },
                // nextJoin: {
                //     table: "invoice_bills",
                //     column: "document_row_id"
                // }
            };

            connection.select({
                from:join_logic_3
            }).then(function (result) {
                if (result.length){
                    expected_result.invoice_creator = result[0].invoice_creators;
                    Object.assign(expected_result,result[0]);

                    /// authorized documents with user
                    let join_logic_5 = {
                        table1: {
                            table: "authorized_documents",
                            column:"user_id",
                            where:{
                                document_row_id: document_row_id
                            }
                        },
                        join: 'inner',
                        table2: {
                            table: "invoice_authorizers",
                            column: "user_id"
                        },
                    };
                    connection.select({
                        from:join_logic_5
                    }).then(function (result) {
                        if (result.length){
                            expected_result.invoice_authorizer = result[0].invoice_authorizers;
                        }

                        /// return raw document
                        let join_logic_6 = {
                            table1: {
                                table: "invoice_bill_returns",
                                column:"document_row_id",
                                where:{
                                    document_row_id_of: document_row_id
                                }
                            },
                            join: 'inner',
                            table2: {
                                table: "documents",
                                column: "id"
                            },
                        };
                        connection.select({
                            from:join_logic_6
                        }).then(function (result) {
                            if (result.length){
                                let return_info = result[0];
                                let new_return_info = return_info.invoice_bill_returns;
                                new_return_info.document_id = return_info.documents.document_id;
                                expected_result.invoice_bill_returns = new_return_info;
                            }

                            /// invoice items
                            let join_logic_7 = {
                                table1: {
                                    table: "invoice_bill_items",
                                    column:"item_id",
                                    where:{
                                        document_row_id: document_row_id
                                    }
                                },
                                join: 'inner',
                                table2: {
                                    table: "items",
                                    column: "item_id"
                                },
                                nextJoin: {
                                    table: "invoice_bill_items",
                                    column: "unit_id"
                                }
                            };
                            let join_logic_8 = {
                                table1: join_logic_7,
                                join: 'inner',
                                table2: {
                                    table: "item_units",
                                    column: "id"
                                },
                            };
                            connection.select({
                                from:join_logic_8
                            }).then(function (result) {
                                let invoice_bill_items = [];
                                let i = 1;
                                for(let item of result){
                                    let item_info = item.items;
                                    let unit_info = item.item_units;
                                    let new_item_info = item.invoice_bill_items;
                                    new_item_info.sl = i;
                                    new_item_info.name = item_info.name;
                                    new_item_info.code = item_info.code;
                                    new_item_info.unit_name = unit_info.unit_name;
                                    invoice_bill_items.push(new_item_info);
                                    i++;
                                }
                                expected_result['items'] = invoice_bill_items;

                                /// invoice bill transports
                                let join_logic_9 = {
                                    table1: {
                                        table: "invoice_bill_transports",
                                        column:"transport",
                                        where:{
                                            document_row_id: document_row_id
                                        }
                                    },
                                    join: 'inner',
                                    table2: {
                                        table: "transports",
                                        column: "transport_id"
                                    },
                                    nextJoin: {
                                        table: "invoice_bill_transports",
                                        column: "cost_type"
                                    }
                                };
                                let join_logic_10 = {
                                    table1: join_logic_9,
                                    join: 'inner',
                                    table2: {
                                        table: "tags",
                                        column: "id"
                                    },
                                };
                                connection.select({
                                    from:join_logic_10
                                }).then(function (result) {
                                    let invoice_bill_transports = [];
                                    for (let item of result){
                                        let new_transport_info = item.invoice_bill_transports;
                                        let transport_info = item.transports;
                                        let tag_info = item.tags;
                                        new_transport_info.transport = transport_info.name;
                                        new_transport_info.cost_type = tag_info.tag;
                                        invoice_bill_transports.push(new_transport_info);
                                    }
                                    expected_result['transports'] = invoice_bill_transports;

                                    /////make full info for this document
                                    let document_info = expected_result.invoice_bills;
                                    let document_raw_info = expected_result.documents;
                                    let payment_info = expected_result.payments;
                                    let customer_info = expected_result.customer_vendors;

                                    document_info.document_type = "Invoice";
                                    document_info.type_option_name = "Cash sale";
                                    document_info.invoice_time = document_raw_info.time;
                                    document_info.receiver_name = customer_info.name;
                                    document_info.receiver_mobile = customer_info.mobile;
                                    document_info.receiver_address_line_1 = customer_info.address_line_1;
                                    document_info.receiver_address_line_2 = customer_info.address_line_2;
                                    document_info.receiver_email = customer_info.email;
                                    document_info.receiver_image = "static/app/assets/img/default/profile.png";
                                    document_info.items = expected_result.items;
                                    document_info.transports = expected_result.transports;
                                    document_info.transports_available = 0;
                                    if (document_info.transports.length){
                                        document_info.transports_available = 1;
                                    }
                                    document_info.authorized = document_raw_info.authorization_status;
                                    document_info.document_id = document_raw_info.document_id;
                                    document_info.member_id = document_raw_info.member_id;
                                    document_info.payment_status = document_raw_info.payment_status;
                                    document_info.print_date = moment().format("YYYY-MM-DD");
                                    document_info.invoice_date = moment(document_info.invoice_time).format("YYYY-MM-DD");

                                    if (expected_result.invoice_bill_returns !== undefined){
                                        document_info.sale_return = expected_result.invoice_bill_returns.document_id;
                                    }
                                    document_info.amount_as_words = Models.convertNumberToWords(document_info.net_payable_amount);
                                    let sender = expected_result.invoice_creator;
                                    let authorizer = expected_result.invoice_authorizer;
                                    document_info.sender_name = sender.name;
                                    document_info.sender_member_id = sender.member_id;
                                    document_info.prepare_user_name = sender.name;
                                    document_info.prepare_signature = "";
                                    document_info.prepare_signature_switch = 0;

                                    document_info.authorize_user_name = "";
                                    document_info.authorize_signature = "";
                                    document_info.authorize_signature_switch = 0;
                                    if (authorizer !== undefined){
                                        document_info.authorize_user_name = authorizer.name;
                                    }
                                    call_back(document_info);

                                }).catch(function (error) {
                                    return_object.errors.push(error.message);
                                    call_back(return_object);
                                });


                            }).catch(function (error) {
                                return_object.errors.push(error.message);
                                call_back(return_object);
                            });

                        }).catch(function (error) {
                            return_object.errors.push(error.message);
                            call_back(return_object);
                        });

                    }).catch(function (error) {
                        return_object.errors.push(error.message);
                        call_back(return_object);
                    });


                }
                else {
                    return_object.messages.push("Document creator information not found");
                    call_back(return_object);
                }

            }).catch(function (error) {
                return_object.errors.push(error.message);
                call_back(return_object);
            });


        }
        else{
            return_object.messages.push("Document not found");
            call_back(return_object);
        }

    }).catch(function (error) {
        return_object.errors.push(error.message);
        call_back(return_object);
    });
};

Models.notify_message = function(messages){
    let m_length = messages.length;
    let info_html = "";
    // If message available
    if(m_length){
        let message_html = '';
        for (let message in messages) {
            message_html += "<p>"+messages[message]+"</p>";
        }
        info_html += message_html;
        Models.notify(info_html,"top-center",5000)
    }
};
Models.update_inputs = function(){
    $("input,.md-input").each(function () {
        altair_md.update_input($(this));
    });

};

Models.init_requirement = function(){
    altair_md.inputs();
    altair_forms.switches();
    altair_md.checkbox_radio();
    altair_md.fab_toolbar();
    Models.update_inputs();
    // Models.dropify();
};

Models.dropify = function(options={},elem='.dropify'){
  $(elem).dropify(options);
};

Models.demo_countries_init = function(element = ".countries"){
    let country_selectize = Models.custom_selectize(element)
};

Models.drug_drop_upload = function(params,call_back,options={}) {
    var progressbar = $("#file_upload-progressbar"),
        bar         = progressbar.find('.uk-progress-bar'),
        settings    = {
            action: 'request', // Target url for the upload
            allow : '*.(json)', // File filter  format like jpg|jpeg|gif|png
            params : params,
            loadstart: function() {
                bar.css("width", "0%").text("0%");
                progressbar.removeClass("uk-hidden");

            },
            progress: function(percent) {
                percent = Math.ceil(percent);
                bar.css("width", percent+"%").text(percent+"%");
            },
            allcomplete: function(response,xhr) {

                bar.css("width", "100%").text("100%");
                setTimeout(function(){
                    progressbar.addClass("uk-hidden");
                }, 250);
                setTimeout(function() {
                    UIkit.notify({
                        message: "Upload Completed",
                        pos: 'top-right'
                    });
                },280);
                try {
                    let data = JSON.parse(response);
                    Models.informer(data);
                    call_back(data,status);
                }catch (e) {
                    Models.server_response(response);
                }


            }
        };
        $.extend(settings,options);

    var select = UIkit.uploadSelect($("#file_upload-select"), settings),
        drop   = UIkit.uploadDrop($("#file_upload-drop"), settings);
};

Models.find_index = function (docs,key,value) {
  let index_number=docs.findIndex(x => x[key] === value);
  return index_number;
};

Models.search_in_array = function(array,keyword){
    let result = array.filter(item => item.indexOf(keyword) > -1);
    return result;
};
Models.menu_maker = function (parent_id,main_menus,include=false){
    let menu_list = [];
    let menus = Models.custom_filter(main_menus,"parent_id",parent_id,true);
    for (let x in menus){
        let item = menus[x];
        let menu_id = item.id;
        let exist = true;
        if (include){
            let possible = include.indexOf(menu_id);

            if (possible !== -1 || item.menu_type === 'multiple'){
                exist = true;
            }
            else{
                exist = false;
            }
        }
        if (exist){
            item['menus'] = Models.menu_maker(menu_id,main_menus,include);
            menu_list.push(item);
        }

    }
    return menu_list;
};
Models.tree_maker_processor = function (parent_id,list_of_data){
    let tree = [];
    let tree_by_parent = Models.filter_in_array(list_of_data,{parent_id:parent_id},true);
    for (let item of tree_by_parent){
        let menu_id = item.id;
        item['tree'] = Models.tree_maker_processor(menu_id,list_of_data);
        tree.push(item);
    }
    return tree;
};

Models.tree_maker = function (list_of_data){
    let tree = [];
    let tree_by_parent = Models.filter_in_array(list_of_data,{parent_id:0},true);
    for (let item of tree_by_parent){
        let menu_id = item.id;
        item['tree'] = Models.tree_maker_processor(menu_id,list_of_data);
        tree.push(item);
    }
    return tree;
};

Models.get_main_menus = function($http,$rootScope,call_back){
    if ($rootScope.main_menus !== undefined){
        call_back($rootScope.main_menus);
    } else{
        Models.retrieve_data($http,"main_menus",{},function (data,status) {
            if (data.find_data !== undefined){
                $rootScope.main_menus = data.find_data;
                call_back(data.find_data);

            }
            else{
                console.info('data not found');
            }
        },{},true);
    }
};
Models.user_menu_init = function($http,$rootScope,call_back){
    Models.get_basic_info($http,$rootScope,function () {
        Models.get_main_menus($http,$rootScope,function (data) {
            let controller_type = Models.logged_user_type($rootScope);
            let include = false;
            if (controller_type === "admin"){
                let access_menus = Models.user_access_menus($rootScope);
                let access_keys = [];
                for (access_menu of access_menus){
                    access_keys.push(Number(access_menu.value));
                }
                include = access_keys;
            }
            let main_menus = data;
            if (main_menus !== undefined && $rootScope.basic_info.logged_user_id !==undefined){
                let parent_menus = Models.custom_filter(main_menus,"parent_id",0,true);
                let menu_list = [];
                for (let x in parent_menus){
                    let item = parent_menus[x];
                    let menu_id = item.id;
                    let new_menus = Models.menu_maker(menu_id,main_menus,include);
                    if(new_menus.length || item.menu_type === 'single'){
                        item['menus'] = new_menus;
                        if (Models.logged_user_type($rootScope) === "admin"){
                            if (item.menu_type === 'single' && Models.main_menu_right(menu_id,$rootScope)){
                                menu_list.push(item);
                            }
                            else if (item.menu_type !== 'single') {
                                menu_list.push(item);
                            }
                        }
                        else{
                            menu_list.push(item);
                        }


                    }
                }
                call_back(menu_list);
            }
            else{
                call_back([]);
            }

        });
    });

};

Models.tags_maker = function(element,options = {}){
    $(element).not("input.selectized,.multi.tags,.plugin-remove_button,.selectize-dropdown,.selectize-control").each(function () {
        let default_options = {
            delimiter: ',',
            persist: true,
            valueField: 'value',
            labelField: 'label',
            searchField: ['label','value','mobile'],
            create: function(input) {
                return {
                    value: input,
                    label: input
                }
            },
            onDropdownOpen: function($dropdown) {
                $dropdown
                    .hide()
                    .velocity('slideDown', {
                        begin: function() {
                            $dropdown.css({'margin-top':'0'})
                        },
                        duration: 200,
                        easing: easing_swiftOut
                    });

            },
            onDropdownClose: function($dropdown) {
                $dropdown
                    .show()
                    .velocity('slideUp', {
                        complete: function() {
                            $dropdown.css({'margin-top':''})
                        },
                        duration: 200,
                        easing: easing_swiftOut
                    })
            },
            heightAdjust:function (instance) {
                setTimeout(function () {
                    let height_of_items = $(instance.$control).outerHeight();
                    $(instance.$wrapper).height(height_of_items - 4);

                    $(window).resize(function () {
                        let height_of_items = (instance.$control).height();
                        $(instance.$wrapper).height(height_of_items - 4);
                    })
                });

            }
        };
        $.extend(default_options,options);
        $(this).selectize(default_options);
    });
};

Models.custom_selectize = function(element,options = {},element_type=false /* just name or html object*/){
    if(element_type){
        var available=Models.have(element,true);
    }
    else{
        var available=Models.have(element);
    }
    if(available){
        if(element_type){
            var this_elem=element;
        }
        else{
            var this_elem=$(element);
        }
        // console.log(this_elem.)
        this_elem.not("select.selectized,.plugin-remove_button,.selectize-dropdown,.selectize-control").each(function () {
            let default_options = {
                plugins: {
                    // 'remove_button': {
                    //     label: ''
                    // }
                },
                valueField: 'value',
                labelField: 'label',
                searchField: ['label'],
                defaultSearchField: ['label'],
                advanceSearchOption:false,
                dropDownAnimation:true,
                hideSelected: true,
                sortField: [
                    {
                        field: 'label',
                        direction: 'asc'
                    },
                ],
                heightAdjust:function (instance) {
                    setTimeout(function () {
                        let height_of_items = $(instance.$control).outerHeight();
                        $(instance.$wrapper).height(height_of_items - 4);

                        $(window).resize(function () {
                            let height_of_items = (instance.$control).height();
                            $(instance.$wrapper).height(height_of_items - 4);
                        })
                    });

                }

            };
            let dropdownevents = {
                onDropdownOpen: function($dropdown) {
                    $dropdown
                        .hide()
                        .velocity('slideDown', {
                            begin: function() {
                                $dropdown.css({'margin-top':'0'})
                            },
                            duration: 200,
                            easing: easing_swiftOut
                        });

                },
                onDropdownClose: function($dropdown) {
                    $dropdown
                        .show()
                        .velocity('slideUp', {
                            complete: function() {
                                $dropdown.css({'margin-top':''})
                            },
                            duration: 200,
                            easing: easing_swiftOut
                        })
                },
            };



            $.extend(default_options,options);
            if (default_options.dropDownAnimation){
                $.extend(default_options,dropdownevents);
            }

            let estimate_elem = $(this);
            let default_search_keys = default_options.searchField;

            if(default_options.searchField.length > 1 && default_options.advanceSearchOption){
                estimate_elem.wrap('<div class="uk-input-group selectize-advance-option"></div>');
                estimate_elem.after('<span class="uk-input-group-addon">' +
                    '<div class="uk-button-dropdown" data-uk-dropdown="{mode:\'click\',pos:\'left-top\'}">' +
                    '            <i class="material-icons md-icon">more_vert</i>' +
                    '            <div class="uk-dropdown">' +
                    '            <labe>Search options</labe>' +
                    '                <input type="text" class="search-keys">' +
                    '            </div>' +
                    '        </div>' +
                    '</span>');
            }

            estimate_elem.selectize(default_options);
            if(default_options.searchField.length > 1 && default_options.advanceSearchOption){
                let wrap = estimate_elem.closest(".selectize-advance-option");
                let key_selector = wrap.find(".search-keys");
                Models.tags_maker(key_selector, {
                    placeholder: "Search options",
                    create: false,
                    plugins: {
                        'remove_button': {
                            label: ''
                        }
                    },
                    onChange: function (search_fields) {
                        if (search_fields === "") {
                            search_fields = [];
                        }
                        else {
                            search_fields = search_fields.split(",");
                        }
                        let parent_selectize = $(this.$input).closest(".selectize-advance-option").find("select").get(0).selectize;
                        if (!search_fields.length) {
                            search_fields.push("label");
                        }
                        parent_selectize.settings.searchField = search_fields;

                        Models.selectize_height_reinitialized(this);
                    },
                    onInitialize: function () {
                        let instance = this;
                        let defaultSearchField = default_options.defaultSearchField;
                        for (let item of default_search_keys) {
                            instance.addOption({value: item, label: Models.readable_text(item)});
                        }
                        for(let item of defaultSearchField){
                            instance.addItem(item);
                        }
                        key_selector.next(".selectize-control.search-keys").css("min-height","30px");

                        $(instance.$input).closest(".uk-button-dropdown").on("show.uk.dropdown",function (e) {
                            Models.selectize_height_reinitialized(instance);

                        });

                    }
                });

                $(key_selector).next(".selectize-control").find(".items").on("click", "a", function (e) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                });
            }
        });
    }
    else{
        console.log("Not exist select element!");
    }
};



//for add item category an spcifications manage

Models.get_categories = function ($http,$rootScope,call_back) {
    if($rootScope.basic_info.categories !== undefined){
        let categories = $rootScope.basic_info.categories;
        call_back(categories);
    }
    else{
        Models.request_sender($http,"get","categories",function (data) {
            if (data.status){
                let categories = data.find_data;
                call_back(categories);
            }
        })
    }
};

Models.category_maker = function (parent_id,main_categories,edit=true,category_delete=true){
    let category_list = [];
    let categories = Models.custom_filter(main_categories,"parent_id",parent_id,true);
    for (let x in categories){
        let item = categories[x];
        let category_id = item.id;
        item['title'] = item.name;

        if (edit){
            item['title'] += '<i class="material-icons edit" data-id="'+category_id+'" data-uk-tooltip="" title="Edit">create</i>';
        }
        if (category_delete){
            item['title'] += '<i class="material-icons delete" data-id="'+category_id+'" data-uk-tooltip="" title="Delete">delete_forever</i>';
        }

        item['key'] = item.id;
        item['children'] = Models.category_maker(category_id,main_categories,edit,category_delete);
        category_list.push(item);
    }
    return category_list;
};

Models.get_category_ids = function (parent_id,main_categories){
    let category_ids = [];
    let categories = Models.custom_filter(main_categories,"parent_id",parent_id,true);
    for (let x in categories){
        let item = categories[x];
        let category_id = item.id;
        let children = Models.get_category_ids(category_id,main_categories);
        category_ids.push(category_id);
        category_ids = category_ids.concat(children);
    }
    return category_ids;
};

//this for add category parent category choser
Models.category_tree_init = function ($http, $rootScope,call_back,edit=true,category_delete=true) {

    Models.get_basic_info($http,$rootScope,function () {
        Models.get_categories($http,$rootScope,function (categories) {
            let parent_categories = Models.custom_filter(categories,"parent_id",'0',true);
            let category_list = [];
            for (let x in parent_categories){
                let item = parent_categories[x];
                let category_id = item.id;
                item['title'] = item.name;

                if (edit){
                    item['title'] += '<i class="material-icons edit" data-id="'+category_id+'" data-uk-tooltip="" title="Edit">create</i>';
                }
                if (category_delete){
                    item['title'] += '<i class="material-icons delete" data-id="'+category_id+'" data-uk-tooltip="" title="Delete">delete_forever</i>';
                }


                item['key'] = item.id;
                let new_categories = Models.category_maker(category_id,categories,edit,category_delete);
                // if(new_categories.length){
                item['children'] = new_categories;
                category_list.push(item);
                // }
            }
            call_back(category_list);
        });
    });

};

Models.category_manager = function($http,$rootScope,$scope,$timeout,options={}){
    let default_options = {
        default_key:0
    };
    Object.assign(default_options,options);

    let edit = false;
    let del = false;
    let add = false;
    let logged_user_type = Models.logged_user_type($rootScope);
    if ( logged_user_type === "system_designer" || logged_user_type === "admin"){
        add = true;
        edit = true;
        del = true;
    }
    if (!add){
        $(".category-add-section").addClass("uk-hidden");
    }


    Models.category_tree_init($http,$rootScope,function (categories) {
        categories.push({title: "Uncategoriezed", key: "0",active:true,selected:true});
        $timeout(function () {
            Models.tree_script_loader(function () {
                altair_tree.tree_a(".tree-radio",{
                    source:categories,
                    selectMode:1,
                    select:function (event,data) {
                        let node = data.node;
                        if (node.selected){
                            node.setActive();
                        }
                    },
                    init:function (event,tree_data) {
                        if (default_options.default_key){
                            let tree = tree_data.tree;
                            let new_node = tree.getNodeByKey(default_options.default_key);
                            if (new_node){
                                let active_node = tree.getActiveNode();
                                active_node.setActive(false);
                                active_node.setSelected(false);

                                new_node.setActive(true);
                                new_node.setSelected(true);
                            }

                        }
                        $("#page_content").on("click",".category-tree .delete",function () {
                            let id = $(this).attr('data-id');
                            Models.confirm(function () {
                                if (id){
                                    Models.request_sender($http,"other","deleter",function (data) {
                                        if (data.status){
                                            let tree = tree_data.tree;
                                            let node = tree.getNodeByKey(id);
                                            if (node){
                                                node.remove();
                                                // set default node
                                                let default_node = tree.getNodeByKey("0");
                                                default_node.setActive();
                                                default_node.setSelected();
                                            }
                                        }
                                    },["'categories'",id]);
                                }
                            });

                        });
                        $("#page_content").on("click",".category-tree .edit",function () {
                            let id = $(this).attr('data-id');
                            let tree = tree_data.tree;
                            let node = tree.getNodeByKey(id);

                            let modal_content = null;
                            if (node){
                                Models.request_sender($http,"get","category_info",function (category) {
                                    if (category.id !== undefined){
                                        let edit_form = 'Edit category of (' + node.data.name + ' )'+
                                            '<div class="uk-margin-bottom uk-margin-top">' +
                                            '<label>Category name</label>' +
                                            '<input type="text" class="md-input" name="category_name"> ' +
                                            '</div>' +
                                            '<div class="uk-margin-bottom">' +
                                            '<label>Icon</label>' +
                                            '<input type="text" class="md-input" name="icon"> ' +
                                            '</div>';
                                        Models.confirm(function () {
                                            let category_name = modal_content.find("[name='category_name']").val();
                                            let icon = modal_content.find("[name='icon']").val();
                                            if (id){
                                                let other = {
                                                    data:{
                                                        category_name:category_name,
                                                        icon:icon,
                                                        id:id
                                                    }
                                                };
                                                Models.request_sender($http,"update","edit_item_category",function (data) {
                                                    if (data.status){
                                                        node.setTitle(data.data.title);

                                                    }
                                                },[],other);
                                            }
                                        },edit_form,function () {

                                        },{
                                            onModalShow:function (modal) {
                                                let content = $(modal.dialog);
                                                modal_content = content;
                                                content.find("[name='category_name']").val(category.name);
                                                content.find("[name='icon']").val(category.icon);
                                                Models.init_requirement();

                                            }
                                        });
                                    }
                                },["'"+id+"'"]);

                            }


                        });

                    }
                });
            });

        });
    },edit,del);

    /// category add
    let parent = $(".category-add-section");
    $scope.add_category = function () {
        $scope.category_form_open();
    };
    $scope.category_form_dismiss = function () {
        parent.find(".add-category").removeClass("uk-hidden");
        parent.find(".category-add-form").addClass("uk-hidden");
        parent.find(".close").addClass("uk-hidden");
    };
    $scope.category_form_open = function () {
        parent.find(".add-category").addClass("uk-hidden");
        parent.find(".category-add-form").removeClass("uk-hidden");
        parent.find(".close").removeClass("uk-hidden");
    };
    $scope.save_category = function () {
        let name_field = parent.find("input[name='name']");
        let category_name = name_field.val();
        if (category_name){
            let tree_element = $(".tree-radio");
            let tree = tree_element.fancytree("getTree");
            let node = tree.getActiveNode();
            if (node){
                let key = node.key;
                if (key ===""){
                    Models.notify("Select a category first");
                }
                else{
                    let other = {
                        data:{
                            parent_id:key,
                            name:category_name
                        }
                    };
                    Models.request_sender($http,"post","add_category",function (data) {
                        if (data.status){
                            let parent_id = Number(key);
                            if (!parent_id){
                                let rootNode = tree_element.fancytree("getRootNode");
                                    node = rootNode;
                            }
                            let node_data = data.data;
                            node.addChildren(node_data);
                            node.setExpanded();
                            $scope.category_form_dismiss();
                            name_field.val("");
                        }
                    },[],other);
                }
            }
            else{
                console.log("Node null");
            }
            // console.log(tree);

        }
    };
};


// map source manager for  mapping
Models.get_map_source = function ($http,$rootScope,source_type,call_back,exclude_map=false,accounts_category=null,include_advance_type=true) {
    if($rootScope.basic_info.map_sources !== undefined){
        let sources = $rootScope.basic_info.map_sources;
        call_back(sources);
    }
    else{
        Models.request_sender($http,"get","map_sources",function (data) {
            if (data.status){
                let sources = data.find_data;
                call_back(sources);
            }
        },["'"+source_type+"'",exclude_map,accounts_category,include_advance_type]);
    }
};
Models.map_source_maker = function (parent_id,main_sources,option={}){
    let default_option = {
        icon:false,
        delete:true,
        source_type:null,
        edit:true
    };
    Object.assign(default_option,option);
    if (!default_option.source_type){
        Models.notify("Source type undefined"+ " in map source maker");
        return false;
    }
    let source_list = [];
    let sources = Models.custom_filter(main_sources,"parent_id",parent_id,true);
    for (let x in sources){
        let item = sources[x];
        let source_id = item.id;
        let delete_icon = "";
        if (default_option.delete){
            delete_icon = ' <i class="material-icons delete" data-uk-tooltip="" title="Delete">delete_forever</i>';
        }
        if (default_option.edit){
            delete_icon += '<i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
        }
        item['title'] = item.name + delete_icon;
        item['key'] = item.id;
        if (default_option.icon){
            item['icon'] = item.source_icon;
        }
        item['children'] = Models.map_source_maker(source_id,main_sources,default_option);
        source_list.push(item);
    }
    return source_list;
};
Models.map_source_tree_init = function ($http, $rootScope,call_back,option={}) {
    let default_option = {
        icon:false,
        delete:true,
        source_type:null,
        map_exclude:false,
        edit:true,
        accounts_category:0,
        advance_type:true

    };
    Object.assign(default_option,option);
    if (!default_option.source_type){
        Models.notify("Source type undefined" +" in tree init");
        return false;
    }
    Models.get_basic_info($http,$rootScope,function () {
        Models.get_map_source($http,$rootScope,default_option.source_type,function (sources) {
            if (default_option.source_type==="document"){
                // console.log(sources);
            }

            let parent_sources = Models.custom_filter(sources,"parent_id",'0',true);
            let source_list = [];
            for (let x in parent_sources){
                let item = parent_sources[x];
                let source_id = item.id;
                let delete_icon = "";
                if (default_option.delete){
                    delete_icon = ' <i class="material-icons delete" data-id="'+source_id+'" data-uk-tooltip="" title="Delete">delete_forever</i> ';
                }
                if (default_option.edit){
                    delete_icon += '<i data-id="'+source_id+'" class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
                }
                item['title'] = item.name + delete_icon;
                item['key'] = item.id;
                item['comment'] = item.comment;
                if (default_option.icon){
                    item['icon'] = item.source_icon;
                }

                let new_source = Models.map_source_maker(source_id,sources,default_option);
                // if(new_categories.length){
                item['children'] = new_source;
                source_list.push(item);
                // }
            }
            call_back(source_list);
        },default_option.map_exclude,default_option.accounts_category,default_option.advance_type);
    });

};

Models.map_source_manager = function($http,$rootScope,$scope,$timeout,options={}){
    let default_options = {
        default_key:0,
        source_type:null,
        tree_element:null,
        section_element:null,
        delete:true,
        edit:true,
        accounts_category:0,
        advance_type:true
    };
    Object.assign(default_options,options);
    if (!default_options.source_type){
        Models.notify("Source type undefined"+" in source manager");
        return false;
    }
    if (!default_options.tree_element){
        Models.notify("Tree element undefined");
        return false;
    }
    if (!default_options.section_element){
        Models.notify("Section element undefined");
        return false;
    }

    let option = {
        source_type:default_options.source_type,
        delete:default_options.delete,
        edit:default_options.edit,
        accounts_category:default_options.accounts_category,
        advance_type:default_options.advance_type
    };

    /// initiate tag chooser

    // Models.custom_selectize(".fixed-source");
    Models.map_source_tree_init($http,$rootScope,function (source_list) {
        source_list.push({title: "None", key: "0",active:true,selected:true});
        $timeout(function () {
            Models.tree_script_loader(function () {
                let tree = altair_tree.tree_a(default_options.tree_element,{
                    source:source_list,
                    selectMode:1,
                    select:function (event,data) {
                        let node = data.node;
                        if (node.selected){
                            node.setActive();
                        }
                    },
                    init:function (event,tree_data) {
                        let tree = tree_data.tree;
                        if (default_options.default_key){
                            let new_node = tree.getNodeByKey(default_options.default_key);
                            if (new_node){
                                let active_node = tree.getActiveNode();
                                active_node.setActive(false);
                                active_node.setSelected(false);

                                new_node.setActive(true);
                                new_node.setSelected(true);
                            }

                        };
                        $("#page_content").on("click",".delete",function (event) {
                            let node = $.ui.fancytree.getNode(event);
                            let node_id = node.key;
                            if (node_id !== undefined){
                                Models.confirm(function () {
                                    let id = Number(node_id);
                                    if (id){
                                        Models.request_sender($http,"other","deleter",function (data) {
                                            if (data.status){
                                                let tree = tree_data.tree;
                                                let node = tree.getNodeByKey(id.toString());
                                                if (node){
                                                    node.remove();
                                                    // set default node
                                                    let default_node = tree.getNodeByKey("0");
                                                    default_node.setActive();
                                                    default_node.setSelected();
                                                }
                                            }
                                        },["'map_sources'",id]);
                                    }
                                });
                            }


                        });
                        $("#page_content").on("click",".edit",function (event) {
                            let node = $.ui.fancytree.getNode(event);
                            let node_id = node.key;
                            if (node_id !== undefined){
                                let node_data = node.data;
                                $(".document-source-add-section,.account-source-add-section").addClass("uk-hidden");
                                let edit_section = $(".source-edit-section");
                                edit_section.data("map_info",node_data);
                                edit_section.removeClass("uk-hidden");
                                edit_section.find("[name='name']").val(node_data.name);
                                edit_section.find("[name='comment']").val(node_data.comment);
                                edit_section.find("[name='additional_name']").val(node_data.additional_name);
                                edit_section.find("[name='icon']").val(node_data.source_icon);
                                let source_type = node_data.source_type;

                                Models.init_requirement();
                                let id = Number(node_id);
                                edit_section.find(".source-edit-form").attr("data-id",id);

                            }


                        });

                    },
                });

            });

        });
    },option);

    /// category add
    let parent = $(default_options.section_element);
    $scope.add_source = function () {
        $scope.source_form_open();
        Models.update_inputs();
        // let selectize = parent.find("select").get(0).selectize;
        // selectize.setValue("","silent");
        let negative = parent.find("[name='negative']");
        let status = negative.prop("checked");
        if (status){
            negative.click();
        }
    };
    $scope.source_form_dismiss = function () {
        parent.find(".add-source").removeClass("uk-hidden");
        parent.find(".source-add-form").addClass("uk-hidden");
        parent.find(".close").addClass("uk-hidden");
    };
    $scope.update_form_dismiss = function () {
        $(".document-source-edit-section").addClass("uk-hidden");
        $(".document-source-add-section,.account-source-add-section").removeClass("uk-hidden");
    };

    $scope.source_form_open = function () {
        parent.find(".add-source").addClass("uk-hidden");
        parent.find(".source-add-form").removeClass("uk-hidden");
        parent.find(".close").removeClass("uk-hidden");
    };
    $scope.save_source = function () {
        let name_field = parent.find("input[name='name']");
        let source_name = name_field.val();
        let comment = parent.find("[name='comment']").val();
        let icon = parent.find("[name='icon']").val();
        let transaction_type = "";
        if (source_name){
            let tree_element = $(default_options.tree_element);
            let tree = tree_element.fancytree("getTree");
            let node = tree.getActiveNode();
            if (node){
                let key = node.key;
                if (key ===""){
                    Models.notify("Select a source first");
                }
                else{
                    let other = {
                        data:{
                            parent_id:key,
                            name:source_name,
                            comment:comment,
                            icon:icon,
                            transaction_type:transaction_type,
                            accounts_category:default_options.accounts_category,
                        }
                    };
                    Models.request_sender($http,"post","add_map_source",function (data) {
                        if (data.status){
                            let parent_id = Number(key);
                            if (!parent_id){
                                let rootNode = tree_element.fancytree("getRootNode");
                                    node = rootNode;
                            }
                            let node_data = data.data;
                            node.addChildren(node_data);
                            node.setExpanded();
                            $scope.source_form_dismiss();
                            name_field.val("");
                        }
                    },["'"+option.source_type+"'"],other);
                }
            }
            else{
                console.log("Node null");
            }
            // console.log(tree);

        }
    };
    $scope.edit_source = function () {

        let source_type = default_options.source_type;
        let edit_section = $(".source-edit-section");
        let map_info = edit_section.data("map_info");
        let id = Number(edit_section.find(".source-edit-form").attr("data-id"));
        let name_field = edit_section.find("input[name='name']");
        let source_name = name_field.val();
        let comment = edit_section.find("[name='comment']").val();
        let additional_name = null;
        if (edit_section.find("[name='additional_name']").length){
            additional_name = edit_section.find("[name='additional_name']").val();
        }
        let fixed = edit_section.find("[name='fixed']").val();
        let icon = edit_section.find("[name='icon']").val();
        let transaction_type = "";
        if (source_name){
            let tree_element = $(default_options.tree_element);
            let tree = tree_element.fancytree("getTree");
            let edit_node = tree.getNodeByKey(id.toString());
            if (edit_node){
                let other = {
                    data:{
                        name:source_name,
                        comment:comment,
                        icon:icon,
                        id:id,
                        source_type:source_type,
                        fixed:fixed,
                        accounts_category:default_options.accounts_category,
                        parent_id:map_info.parent_id,
                    }
                };
                if (additional_name){
                    other.data.additional_name = additional_name;
                }
                Models.request_sender($http,"update","edit_map_source",function (data) {
                    if (data.status){
                        let edited_title = source_name;
                        if (default_options.delete){
                            edited_title += '<i class="material-icons remove" data-uk-tooltip="" title="Remove">delete_forever</i>';
                        }
                        edited_title += '<i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
                        edit_node.setTitle(edited_title);
                        $scope.update_form_dismiss();
                        edit_node.data.name = source_name;
                        edit_node.data.comment = comment;
                        edit_node.data.icon = icon;
                        edit_node.data.additional_name = additional_name;
                    }
                },["'"+option.source_type+"'"],other);
            }
            else{
                Models.notify("Node not found");
            }


        }
    };

};

Models.map_helper = function (parent_id,drag_data,transaction_type,delete_option=true){
    let list = [];
    let tree = drag_data.tree;
    let node = tree.getNodeByKey(parent_id);
    // console.log(node);

    // if (node){
    //     let node_parent_id = Number(node.data.parent_id);
    //     let delete_icon = '  ';
    //     if (delete_option){
    //         delete_icon += '<i class="material-icons remove" data-uk-tooltip="" title="Remove">delete_forever</i>';
    //     }
    //
    //     list.push(node.data.id);
    //     let get_list = Models.map_helper(node.data.parent_id,drag_data,transaction_type);
    //     list = list.concat(get_list);
    //
    // }

    return list;
};

Models.map_remover = function (node,tree){
    if (node){
        let parent = node.parent;
        parent.removeChild(node);
        // Models.map_remover(id,tree);
    }
};

Models.map_error_finder = function(node){
    // let tree = node.tree;
    // let node_data = node.data;
    // let parent_id = node_data.parent_id;
    // if (Number(parent_id)){
    //     let transaction_type = node_data.transaction_type;
    //     if (transaction_type === "debit" || transaction_type === "credit"){
    //         let parent = node.parent;
    //         Models.map_error_finder(parent);
    //     }
    //     else{
    //         let childes = node.children;
    //         let parent_node = node.parent;
    //         if (childes){
    //             if (childes.length < 2 || childes.length > 2){
    //                 Models.map_error_finder(parent_node);
    //             }
    //             else{
    //                 Models.map_error_remove_helper(node);
    //                 if (parent_node){
    //                     Models.map_error_finder(parent_node);
    //                 }
    //             }
    //         }
    //         else{
    //             Models.map_error_remove_helper(node);
    //             if (parent_node){
    //                 Models.map_error_finder(parent_node);
    //             }
    //         }
    //     }
    // }
    // else{
    //     let childes = node.children;
    //     if (childes){
    //         let error = 0;
    //         for (let child of childes){
    //             let this_childes = child.children;
    //             if (this_childes){
    //                 if (this_childes.length < 2 || this_childes.length > 2){
    //                     let parent_node = child.parent;
    //                     Models.map_error_add_helper(child);
    //                     error++;
    //                 }
    //             }
    //             else{
    //                 Models.map_error_remove_helper(child);
    //             }
    //
    //         }
    //         if (error){
    //             Models.map_error_add_helper(node);
    //         }
    //         else{
    //             Models.map_error_remove_helper(node);
    //         }
    //     }
    //     else{
    //         Models.map_error_remove_helper(node);
    //
    //     }
    // }
};
Models.map_error_add_helper = function(node){
    node.addClass("not-set-error");
};
Models.map_error_remove_helper = function(node){
    node.removeClass("not-set-error");
};

Models.get_countries = function ($http,call_back) {
    if(Models.countries.length){
        let categories = Models.countries;
        call_back(categories);
    }
    else{
        let function_name = "countries()";
        let extra_data = Models.retrive_request_object(function_name);
        let form_data = Models.form_data_maker("",extra_data);

        Models.$http($http,form_data,function (response) {
            call_back(response.find_data);
        })
    }
};

Models.countries_init = function ($http,call_back=function () {}) {
    Models.get_countries($http,function (countries) {
        Models.countries = countries;
        Models.custom_selectize(".country-code-selector",{
            onInitialize:function () {
                for (let x in countries){
                    let item = countries[x];
                    let country_code = item.callingCodes[0];
                    let label = item.alpha2Code+" ("+country_code+")";
                    let value = country_code;
                    let opt_ob = {label: label, value: value};
                    this.addOption(opt_ob);
                    countries[x].calling_code = country_code;
                }
                call_back(this);
            },
            onChange: function (item) {
                let country = Models.custom_filter(countries,'calling_code',item);
                let country_name_field = $(".own-country-name");
                let nationality = {
                    country_name: country.name,
                    calling_code: country.calling_code,
                    region: country.region,
                    flag: country.flag
                };
                Models.selected_country = nationality;
                country_name_field.val(country.name);
                altair_md.update_input(country_name_field);
            }

        });
    });

};


Models.sp_selectize_init = function(list=[],service){
    $(".tags").each(function () {
        Models.tags_maker(this,{
            create:false
        });
    });
    Models.custom_selectize(".specification_selectize",{
        placeholder:"Select specification",
        onInitialize: function () {
            for (let x in list){
                this.addOption(list[x]);
            }
        },
        onChange: function (item) {
            let categories = Models.categories;
            let elem = $(this)[0].$input;
            let cat_id = $(".category-selector").val();
            let specifications = Models.custom_filter(categories,"category_id",cat_id).specifications;
            let values = specifications[item];
            let tag = elem.closest("#d_form_row").find("input.tags");
            let new_instance = tag.get(0).selectize;
                new_instance.clearOptions();
            let tag_list = values.split(",");

            for(let x in tag_list){
                let ob = {
                    text:tag_list[x],
                    value:tag_list[x]
                };
                new_instance.addOption(ob);
            }
        }
    });
};

Models.item_category_init = function($http,call_back=function () {}, sp = true){
  Models.get_categories($http,function (categories) {

      Models.categories = categories;
      if (sp){
          Models.sp_selectize_init();
      }

        Models.custom_selectize(".category-selector",{
            onInitialize: function () {
                for (let x in categories){
                    let item = categories[x];
                    let label = item.category_name;
                    let value = item.category_id;
                    let opt_ob = {label: label, value: value};
                    this.addOption(opt_ob)
                }
                call_back(this);
            },
            onChange: function (item) {
                if (sp){
                    let sp_selectize = $(".specification_selectize").get(0).selectize;
                    sp_selectize.clearOptions();
                    $(".btnSectionRemove").closest("#d_form_row").remove();
                    let specifications = Models.custom_filter(categories,"category_id",item).specifications;
                    let list = [];
                    for (let sp in specifications){
                        let ob = {
                            label:sp,
                            value:sp
                        };
                        sp_selectize.addOption(ob);
                        list.push(ob);
                    }
                    Models.sp_list = Models.get_specifications(item);
                }

            }
        });
        altair_forms.sp_dynamic_fields();
  })
};
Models.get_specifications = function(category_id){
    let categories = Models.categories;
    let specifications = Models.custom_filter(categories,"category_id",category_id).specifications;
    let list = [];
    for (let sp in specifications){
        let ob = {
            label:sp,
            value:sp
        };
        list.push(ob);

    }
    Models.sp_list = list;
    return list;
};
//this for barcode generator
Models.bar_code_selectize_init = function (barcodes,$scope) {
    Models.custom_selectize(".bar-code-selectize",{
        onInitialize: function () {
            for (let x in barcodes){
                let item = barcodes[x];
                let label = item.name;
                let value = item.label;
                let opt_ob = {label: label, value: value};
                this.addOption(opt_ob)
            }
        },
        onChange: function (item) {
            let info = Models.custom_filter(barcodes,"label",item);
            let details = info.comment;
                details += "\n Support:"+info.support;
                details += "\n Length:"+info.length;
                $scope.$apply(function () {
                    $scope.details = details;
                });

        }
    });
    Models.bar_codes = barcodes;
};

Models.data_load = function ($http, $scope, $rootScope, $timeout,call_back) {
    ///function and query from parent controller
    let collection_name = $scope.collection_name;
    let query = $scope.data_query;
    let option = $scope.query_option;
        query = JSON.stringify(query);
        option = JSON.stringify(option);
        $rootScope.rows = [];

    let skip = ($scope.page-1)*$scope.limit;
    // console.log($scope.page);
    if(skip>=0 && skip<$scope.total) {
        $scope.prev_switch = 1;
        let method = "";
            if ($scope.custom_function !== undefined){
                method = $scope.custom_function.function_name;
                let params = $scope.custom_function.parameteres;
                let params_join = params.join();
                if (params.length){
                    params_join += ",";
                }
                method +=  "("+params_join+"'"+$scope.limit+"','"+skip+"')";
            }
            else{
                method = "request_collection_data('" + collection_name + "'," + query + "," + option + ",'" + $scope.limit + "','" + skip + "')";
            }

        let extra_data = Models.retrive_request_object(method);
            extra_data['query'] = query;
        let form_data = Models.form_data_maker("", extra_data);
        Models.$http($http, form_data, function (response, status) {
            // console.log(response);
            let finds = response.find_data || [];
            $rootScope.rows = finds;
            $timeout(function () {
                if (finds.length) {
                    $scope.filtered = $scope.limit * $scope.page;
                    $scope.start_row = $scope.filtered - $scope.limit;
                    altair_md.checkbox_radio();
                    $rootScope.require();
                    if (!$("#ts_pager_filter[role]").length) {
                        altair_tablesorter.pager_filter_example();
                        Models.custom_selectize(".ts_gotoPage",{
                            create: function(input) {
                                return {
                                    value: input,
                                    label: input
                                }
                            },
                        });
                        Models.custom_selectize(".pagesize");
                    }
                    $("#ts_pager_filter").trigger("update");

                    let page_instance = $(".ts_gotoPage").get(0).selectize;
                    page_instance.setValue($scope.page);
                    page_instance.on("change", function (value) {
                        $scope.$apply(function () {
                            $scope.page = value;
                            // $scope.change();
                        })
                    });
                    let limit_instance = $(".pagesize").get(0).selectize;
                    limit_instance.setValue($scope.limit);
                    limit_instance.on("change", function (value) {
                        $scope.$apply(function () {
                            $scope.limit = value;
                            // $scope.change();
                        })
                    });
                }

            });
            call_back(response, status);
        });
    }
    else if(skip <= 0){
        $scope.prev_switch = 0;
        Models.custom_selectize(".ts_gotoPage");
        Models.custom_selectize(".pagesize");
    }
    else if(skip >= $scope.total){
        $scope.next_switch = 0;
        Models.custom_selectize(".ts_gotoPage");
        Models.custom_selectize(".pagesize");
    }

};

Models.export_data_from_data_table = function ($http,options={}, call_back=function () {}) {
    let default_options = {
        "columns": "*",
        "sql":"",
        "sql_data": {},
        "table_name":"",
        "limit":0,
        "skip":0,
        "data":{}
    };
    Object.assign(default_options,options);
    ///function and query from parent controller
    let default_data = {
        query_data:JSON.stringify({
            sql:default_options.sql,
            sql_data:default_options.sql_data,
            columns:default_options.columns
        }),
        export:true
    };
    Object.assign(default_data,default_options.data);
    let other = {
            data: default_data
        }
    ;
    Models.request_sender($http,"get","request_data_list",function (response) {
        if (response.status){
            let download_info = response;
            Models.file_downloader($http,download_info,function () {
                call_back(response);
            })
        }
    },["'"+default_options.table_name+"'",default_options.limit,default_options.skip],other);
};

Models.file_downloader = function($http,download_info,call_back,with_date=false){
    let pathoffile = download_info.file_path;
    let filename = download_info.file_name;

    let link = document.createElement("a");
    // If you don't know the name or want to use
    // the webserver default set name = ''
    link.setAttribute('target', "_self");
    if (with_date){
        let split_link = pathoffile.split("/");
        if (split_link.length){
            let split_file_name = split_link[split_link.length - 1];
            if (split_file_name !== undefined && split_file_name !== ""){
                let name_split = split_file_name.split(".");
                let extension = name_split[name_split.length - 1];
                let just_name = "";
                for(let i = 0; i < name_split.length - 1; i++){
                    just_name += name_split[i];
                }
                filename = just_name + moment().format("DD-MM-YYYY HH-mm A.") + extension;

            }

        }

    }

    link.setAttribute('download', filename);
    link.href = pathoffile;
    document.body.appendChild(link);
    link.click();
    link.remove();


};



Models.total_counter = function($http, $scope,call_back){
    ///function and query from parent controller
    let data = {
        "columns": "*",
        "sql":"",
        "sql_data": {}
    };
    Object.assign(data,$scope.query_data);
    let collection_name = $scope.collection_name;
    let method = "request_data_list('" + collection_name + "',0,0,true)";
    let extra_data = Models.retrive_request_object(method);
    extra_data['query_data'] = JSON.stringify(data);
    if ($scope.more_data !== undefined) {
        Object.assign(extra_data,$scope.more_data);
    }
    let form_data = Models.form_data_maker("",extra_data);
    Models.$http($http,form_data,function (response,status) {
        // console.log(response);
        call_back(response,status);
    });
};

Models.activate = function ($http,$rootScope,activate_id,call_back = function () {}) {
    let function_name = "activate(request,'"+activate_id+"')";
    let extra_data = Models.common_request_object(function_name);
    let form_data = Models.form_data_maker("",extra_data);

    Models.$http($http,form_data,function (response,status) {
        call_back(response,status);
    });
};

Models.request_data_load = function ($http, $scope, $rootScope, $timeout,call_back,not_more_call_back=function () {},rows_in_rootscope=false) {
    let data = {
        "columns": "*",
        "sql":"",
        "sql_data": {}
    };
    Object.assign(data,$scope.query_data);
    let collection_name = $scope.collection_name;
    let skip = $scope.skip;
    // console.log($scope.page);
    if(skip>=0 && skip<$scope.total) {
        $scope.prev_switch = 1;
        let method = "request_data_list('" + collection_name + "','" + $scope.limit + "','" + skip + "')";

        let extra_data = Models.retrive_request_object(method);
        extra_data['query_data'] = JSON.stringify(data);
        let form_data = Models.form_data_maker("", extra_data);
        Models.$http($http, form_data, function (response, status) {
            let finds = response.find_data || [];
            if (finds !== undefined){
                if (finds.length) {
                    for (let x in finds) {
                        let item = finds[x];
                        /// check duplicate has been exist , but check first data length maximum 5000
                        if (rows_in_rootscope) {
                            if ($rootScope.rows.length <= 5000){
                                if (Models.unique_checker($scope.rows,item)){
                                    $rootScope.rows.push(item);
                                    $scope.skip += 1;
                                }
                            }
                            else{
                                $rootScope.rows.push(item);
                                $scope.skip += 1;
                            }
                        }
                        else{
                            if ($scope.rows.length <= 5000){
                                if (Models.unique_checker($scope.rows,item)){
                                    $scope.rows.push(item);
                                    $scope.skip += 1;
                                }
                            }
                            else{
                                $scope.rows.push(item);
                                $scope.skip += 1;
                            }
                        }

                    }
                }
            }


            $timeout(function () {
                call_back(response, status);
            });

        });
    }
    else{
        not_more_call_back();
    }
};


Models.load_data_with_limit = function ($http, $scope, $timeout,call_back,finish_call_back=function () {}) {
    let function_name = $scope.function_name;
    let skip = $scope.skip;
    // console.log($scope.page);
    if(skip>=0 && skip<$scope.total) {
        $scope.prev_switch = 1;
        let other = {};
        Object.assign(other,$scope.other);
        Models.request_sender($http,"get",function_name,function (response) {
            let finds = response.find_data || [];
            if (finds.length) {
                for (let item of finds) {
                    /// check duplicate has been exist , but check first data length maximum 5000
                    if ($scope.rows.length <= 5000){
                        if (Models.unique_checker($scope.rows,item)){
                            $scope.rows.push(item);
                            $scope.skip += 1;
                        }
                    }
                    else{
                        $scope.rows.push(item);
                        $scope.skip += 1;
                    }

                }

            }


            $timeout(function () {
                call_back(response, status);
            });
        },["'" + $scope.limit + "'","'" + skip + "'"],other);
    }
    else{
        finish_call_back();
    }
};

Models.load_data_with_limit_total_counter = function ($http, $scope,call_back) {
    let function_name = $scope.function_name;
    let skip = $scope.skip;
    let other = {};
    Object.assign(other,$scope.other);
    Models.request_sender($http,"get",function_name,function (response) {
        if (response.status){
            call_back(response);
        }
    },["'" + $scope.limit + "'","'" + skip + "'",true],other);
};

/// for orders / sales
Models.sales_load_data_with_limit = function ($http, $scope, $timeout,call_back,finish_call_back=function () {}) {
    let function_name = $scope.sales_function_name;
    let skip = $scope.sales_skip;
    // console.log($scope.page);
    if(skip>=0 && skip<$scope.sales_total) {
        $scope.sales_prev_switch = 1;
        let other = {};
        Object.assign(other,$scope.sales_other);
        Models.request_sender($http,"get",function_name,function (response) {
            let finds = response.find_data || [];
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


            $timeout(function () {
                call_back(response, status);
            });
        },["'" + $scope.sales_limit + "'","'" + skip + "'"],other);
    }
    else{
        finish_call_back();
    }
};

Models.sales_load_data_with_limit_total_counter = function ($http, $scope,call_back) {
    let function_name = $scope.sales_function_name;
    let skip = $scope.sales_skip;
    let other = {};
    Object.assign(other,$scope.sales_other);
    Models.request_sender($http,"get",function_name,function (response) {
        if (response.status){
            call_back(response);
        }
    },["'" + $scope.sales_limit + "'","'" + skip + "'",true],other);
};



Models.get_basic_info = function ($http,$rootScope,call_back) {
    if ($rootScope.basic_info !== undefined){
        call_back($rootScope.basic_info);
    } else{
        Models.retrieve_data($http,"basic_info",{},function (data,status) {
            if (data.status){
                $rootScope.basic_info = data.basic_info;
                call_back(data.basic_info);
            }
        },{},true);
    }
};

Models.retrieve_data = function ($http, collection_name, query,call_back,option={},function_name=false,parameteres = []) {
    query = JSON.stringify(query);
    option = JSON.stringify(option);
    let method = "";
    if (function_name) {
        method = collection_name;
        let params = parameteres;
        let params_join = params.join();
        method += "(" + params_join + ")";
    }
    else{
        method = "request_collection_data('" + collection_name + "'," + query + "," + option + ")";
    }
    // console.log(method);
    let extra_data = Models.retrive_request_object(method);
        extra_data['query'] = query;
    let form_data = Models.form_data_maker("", extra_data);
    Models.$http($http,form_data,function (response,status) {
        call_back(response,status);
    })
};

Models.request_sender = function ($http,type,function_name,call_back,parameteres = [],other_feature={},$scope=null) {
    // let query = JSON.stringify(hidden_data);
    let options = {
        form_name:"",
        data:{},
        images: [],
        fancy_tree:[],
        data_list: [],
    };
    Object.assign(options,other_feature);
    let method = function_name;
    let params = parameteres;
    let params_join = params.join();
    method += "(" + params_join + ")";
    let extra_data = {};
    if (type === "get"){
        extra_data = Models.retrive_request_object(method);
    }
    else if (type === "post"){
        extra_data = Models.passed_request_object(method);
    }
    else if (type === "update"){
        extra_data = Models.modify_request_object(method);
    }
    else if (type === "other"){
        extra_data = Models.other_request_object(method);
    }

    // extra_data['hidden_data'] = query;
    Object.assign(extra_data,options.data);
    let form_data = Models.form_data_maker(options.form_name, extra_data,options.images,options.fancy_tree,options.data_list);
    if ($(".multiple-file-uploader[name='image[]']").length){
        let file_input = $(".multiple-file-uploader[name='image[]']")[0];
        let total_files = file_input.totalFiles;
        if (total_files !== undefined){
            if (total_files.length){
                form_data.delete('image[]');
                // Add all files get from saving
                for (var i = 0; i < total_files.length; i++) {
                    form_data.append('image[]', total_files[i].file);
                }
            }

        }
    }

    let start_time = moment().format("YYYY-MM-DD hh:mm:ss");
    Models.$http($http,form_data,function (response,status) {
        let end_time = moment().format("YYYY-MM-DD hh:mm:ss");
        let execution_time = Models.get_time_diff(start_time,end_time);
        // console.log(execution_time);

        call_back(response,status);
    },true,"request",true,$scope);
};

Models.object_text_to_json = function(object_string){
    let valid_string = JSON.stringify(eval("(" + object_string + ")"));
    return JSON.parse(valid_string);
};


Models.add_to_cart = function ($rootScope,$scope, branch_item_id, amount = 1,replace = false,force_item_info=null) {
    let item = Cookies.getJSON(branch_item_id);

    if (item){
        let new_amount = 0;
        if (replace){
            new_amount = amount;
        }
        else{
            new_amount = amount+item.quantity;
        }

        /// This product info for match the stock
        let info_of_product = Models.custom_filter($rootScope.rows,"branch_item_id",branch_item_id);
        if (info_of_product === undefined){
            info_of_product = Models.custom_filter($rootScope.cart,"branch_item_id",branch_item_id);
        }
        if(info_of_product !== undefined){
            let index = Models.index_number($rootScope.cart,"branch_item_id",branch_item_id);
            $rootScope.cart[index].quantity = new_amount;
        }
        Cookies.set(branch_item_id,{
            "quantity": new_amount
        });
    }
    else{
        let item_info;
        if (force_item_info){
            item_info = force_item_info;
        }
        else{
            item_info = Models.custom_filter($rootScope.rows,"branch_item_id",branch_item_id);
        }

        if (item_info.stock <= 0 && Number(item_info.stock_trace)){
            Models.notify("Out of stock",'top-center');
            return false;
        }


        // item_info.quantity = amount;
        Cookies.set(branch_item_id,{
            "quantity": amount
        });
        let new_object = Models.item_info_for_cart(item_info,1);
        $rootScope.cart.push(new_object);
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

Models.merge = function (target_object, new_object) {
    return Object.assign(target_object, new_object);
};
Models.index_number = function(obj,key_name,value){
    return obj.map(function(e) { return e[key_name]; }).indexOf(value);
};
Models.order_info_filter = function (order,$rootScope) {
    let order_items = order.order_items;
    let items = [];
    for(let x in order_items){
        let order_item_info = order_items[x].item_info;
            order_item_info.store_item_id = order_items[x].store_item_id;
        let item_id = order_item_info.item_id;
        let item_info = Models.custom_filter(order.items,"item_id",item_id);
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


Models.altair_init = function () {
    // page onload functions
        altair_page_onload.init();

        // main header
        altair_main_header.init();

        // main sidebar
        // altair_main_sidebar.init(true);
        // secondary sidebar
        altair_secondary_sidebar.init();

        // top bar
        altair_top_bar.init();

        // page heading
        altair_page_heading.init();

        // material design
        altair_md.init();

        // forms
        altair_forms.init();

        // truncate text helper
        altair_helpers.truncate_text($('.truncate-text'));

        // full screen
        altair_helpers.full_screen();

        // table check
        altair_helpers.table_check();

        // print page
        altair_helpers.print_page();
};
Models.id_info = function (user_id, info_name) {
    if (user_id !== undefined){
        let type = user_id.substr(0,3);
        let serial = user_id.substr(3,10);
        let user_row_id = user_id.substr(13,10);
        let device_row_id = user_id.substr(23,10);
        let option = user_id.substr(33,33);
        let self = type+serial+user_row_id+device_row_id;
        let arr = {"type": type, "serial": serial,user_row_id:user_row_id,device_row_id:device_row_id, "option": option,self:self};
        let result = arr[info_name];
        if (result === undefined){
            return false;
        }
        return result;
    }
    else{
        Models.notify("undefined user id for get id info");
        return false;
    }
};

Models.id_type_name = function (user_id,$rootScope) {
    let id_type = Models.id_info(user_id, 'type');
    let reverse_id_types = Models.object_reverse($rootScope.basic_info.id_types);
    let type_name = reverse_id_types[id_type];
    return type_name;
};
Models.id_type = function (type,$rootScope) {
    return $rootScope.basic_info.id_types[type] || null;
};
Models.invoice_status_list = function ($rootScope) {
    return $rootScope.basic_info.invoice_status || [];
};

Models.id_type_option = function (type,$rootScope) {
    return $rootScope.basic_info.id_type_option[type] || null;
};
Models.member_id_prefix = function (type,$rootScope) {
    return $rootScope.basic_info.member_id_prefix[type] || null;
};



Models.object_reverse = function (object) {
    let reverse_object = {};
    for( let x in object){
        let key = x;
        let value = object[x];
        reverse_object[value] = key;
    }
    return reverse_object;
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
Models.modal = function ($interpolate,$scope,element,call_back) {
    let content = $(element).html();
        let result = $interpolate(content)($scope);
        Models.response(result);
        call_back();
};
Models.form_submit = function (form_name,call_back) {
  $(document).on("submit",form_name,function (e) {
      e.preventDefault();
      e.stopImmediatePropagation();
      call_back(this,e);
  });
};

Models.document_update = function ($http,collection_name,where,which,call_back) {
  let function_name = "document_update(request)";
    let extra_data = Models.modify_request_object(function_name);
    let update_object = {
        collection_name: collection_name,
        which:which,
        where:where
    };
    extra_data['update_document'] = JSON.stringify(update_object);
    let form_data = Models.form_data_maker("",extra_data);
    Models.$http($http,form_data,function (response,status) {
        call_back(response,status);
    });
};
// Models.sale_point_rule = function ($rootScope) {
//     let amount = 0
//     let point_rules = $rootScope.basic_info.point_rules;
//     if (point_rules !== undefined){
//         let sale_point_rule = Models.custom_filter()
//     }
//     return amount;
// };

Models.vendor_id = function ($rootScope) {
    let vendor_id = 0;
    let logged_user_id = $rootScope.basic_info.logged_user_id;
    if (logged_user_id !== undefined){
        let id_type = Models.id_type_name(logged_user_id);
        if (id_type === "admin" || id_type === "employee"){
            let active_vendor_id = $rootScope.basic_info.vendor_id;
            if(active_vendor_id !== undefined){
                vendor_id = active_vendor_id;
            }
        }
        else if(id_type === "vendor"){
            vendor_id = logged_user_id;
        }

    }
    return vendor_id;
};
Models.logged_user_type = function ($rootScope) {
    let user_type = null;
    if ($rootScope.basic_info !== undefined){
        let logged_user_id = $rootScope.basic_info.logged_user_id;
        if (logged_user_id !== undefined && logged_user_id){
            let id_type = Models.id_type_name(logged_user_id,$rootScope);
            user_type = id_type;
        }
    }

    return user_type;
};
Models.logged_user_id = function ($rootScope) {
    let user_id = null;
    if ($rootScope.basic_info !== undefined) {
        let logged_user_id = $rootScope.basic_info.logged_user_id;
        if (logged_user_id !== undefined && logged_user_id) {
            user_id = logged_user_id;
        }
    }
    return user_id;
};
Models.logged_branch_id = function ($rootScope) {
    let user_id = null;
    let logged_branch_id = $rootScope.basic_info.logged_branch_id;
    if (logged_branch_id !== undefined && logged_branch_id){
        user_id = logged_branch_id;
    }
    return user_id;
};

Models.logged_user = function ($rootScope) {
    let user = null;
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.logged_user !== undefined){
            user = $rootScope.basic_info.logged_user;
        }
    }
    return user;
};

Models.logged_user_department_exist = function ($rootScope,department) {
    let result = false;
    let user = Models.logged_user($rootScope);
    if (user){
        if ( Models.filter_in_array(user.departments,{tag:department}) ){
            result = true;
        }
    }

    return result;
};

Models.logged_branch = function ($rootScope) {
    let user = null;
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.logged_branch !== undefined){
            user = $rootScope.basic_info.logged_branch;
        }
    }
    return user;
};

Models.software_info = function ($rootScope) {
    let software_info = null;
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.software_info !== undefined){
            software_info = $rootScope.basic_info.software_info;
        }
    }
    return software_info;
};
Models.software_setting_by_key = function(key,$rootScope){
    let setting = null;
    let software_info = Models.software_info($rootScope);
    if (software_info){
        let setting_by_key = software_info[key];
        if (setting_by_key !== undefined){
            setting = setting_by_key;
        }
    }
    return setting;
};
Models.user_setting_by_key = function(key,$rootScope){
    let setting = null;
    if ($rootScope.basic_info !== undefined){
        let user_settings = $rootScope.basic_info.user_settings;
        if (user_settings !== undefined){
            let estimate_setting = user_settings[key];
            if (estimate_setting !== undefined){
                setting = estimate_setting;
            }
        }
    }

    return setting;
};

Models.cron_types = function ($rootScope) {
    let cron_types = null;
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.cron_types !== undefined){
            cron_types = $rootScope.basic_info.cron_types;
        }
    }
    return cron_types;
};


Models.activate_worker_id = function ($rootScope) {
    let user_id = null;
    let activate_worker = $rootScope.basic_info.activate_worker;
    if (activate_worker !== undefined){
        let activate_worker_user_id = activate_worker.user_id;
        if (activate_worker_user_id !== undefined && activate_worker_user_id){
            user_id = activate_worker_user_id;
        }
    }
    return user_id;
};

Models.user_access_menus = function ($rootScope) {
    if ($rootScope.basic_info.logged_user !== undefined){
        return $rootScope.basic_info.logged_user.access_menus;
    }

};
Models.main_menu_right = function(menu_id,$rootScope){
    let permission = false;
    let user_access_menus = Models.user_access_menus($rootScope);
    let get_access_keys = [];
    if ($rootScope.basic_info !== undefined && user_access_menus !== undefined) {
        for (let x of user_access_menus) {
            get_access_keys.push(Number(x.value));
        }
        let exist = get_access_keys.indexOf(menu_id);
        if (exist === -1){
            permission = false;
        }
        else{
            permission = true;
        }
    }
    return permission;
};
Models.menu_permission = function(link,$rootScope){
    let permission = false;
    let user_access_menus = Models.user_access_menus($rootScope);
    let main_menus = $rootScope.main_menus;
    if (main_menus !== undefined){
        let menu_info = Models.filter_in_array(main_menus,{link:link});
        if (menu_info){
            let menu_id = menu_info.id;
            let get_access_keys = [];
            if ($rootScope.basic_info !== undefined && user_access_menus !== undefined) {
                for (let x of user_access_menus) {
                    get_access_keys.push(Number(x.value));
                }
                let exist = get_access_keys.indexOf(menu_id);
                if (exist === -1){
                    permission = false;
                }
                else{
                    permission = true;
                }
            }
        }

    }
    else{
        Models.notify("Main menus not defined");
    }

    return permission;
};

Models.page_name = function ($location,part = []) {
    let path = $location.path();
    let path_part = path.split('/');
    let parts = [];
    parts.push(path_part[1]);
    if (part.length){
        for (let x of part){
            let r = path_part[x];
            if (r !== undefined){
                parts.push(r);
            }
        }
    }
    let result = parts.join("/");
    return result;
};
Models.smart_informer = function (switch_type=1,information="",content_hide=true) {
    // let default_options = {
    //     "element":".message-box",
    //     "close_icon":'<i class=\"material-icons \">close</i>',
    //     "width": "350px",
    //     "top": "0px",
    //     "information": ""
    // };
    // $.extend(default_options,options);
    // console.log(default_options);
    let element = $(".message-box");
    function box_max_height() {
        let body_height = $(document).height();
        let box_height = body_height-100+"px";
        element.children("div").css({
            "max-height": box_height
        });
    }
    box_max_height();
    $(window).resize(function () {
        box_max_height();
    });

    let body_width = $(document).width() + "px";
    let content_element = $("#page_content");

    if (switch_type){
        /*
        "expected expression, got '<'" error for script tag exist in php request return ;
        *
        * */
        element.children("div").html(information);
        element.addClass("active");
        if (content_hide){
            content_element.addClass('overlay')
        }
    }
    else{
        element.removeClass("active");
        if (content_hide){
            content_element.removeClass('overlay')
        }
    }
    $(".message-box-close").click(function (e) {
        e.stopImmediatePropagation();
        Models.smart_informer(0);
    });
};

Models.main_header_status = function (switch_type=1,information="") {
    let status_bar = $(".footer-informer");
    let content_element = status_bar.find(".content");
    if (switch_type){
        status_bar.removeClass("uk-hidden");
        if (status_bar.hasClass("show")){
            content_element.html(information);
        }
        else{
            status_bar.addClass("show");
            content_element.html(information);
        }
    }
    else{
        status_bar.removeClass("show").addClass("uk-hidden");
    }

    $(".footer-informer").on("click",".close-button",function () {
        status_bar.removeClass("show").addClass("uk-hidden");
    });
};
Models.footer_informer = function (switch_type=1,information="") {
    Models.main_header_status(switch_type,information);
};


Models.estimate_storage = function (call_back) {
    navigator.storage.estimate().then(estimate => {
        // estimate.quota is the estimated quota
        // estimate.usage is the estimated number of bytes used
        let quota = estimate.quota;
        let usage = estimate.usage;
        let net_quota = quota - usage;
        let mb_quota = (net_quota/1000000)/2;
        call_back(mb_quota);
    });
};
Models.data_size = function (obj) {
    function size_of(data) {
        let l = encodeURI(data);
        // console.log(l);
        return encodeURI(data).length;
    }
    return size_of(obj);
};
Models.db_init = function (schema) {
    let db_name ='tims';

    let db =  {
        name: db_name,
        tables: schema
    };
    return connection.isDbExist(db_name).then(function(isExist) {
        if (isExist) {
            connection.openDb(db_name);
        } else {
            connection.createDb(db);
        }
    }).catch(function(err) {
        console.error(err);
    });
};
Models.make_random_id = function(length) {
    let result           = '';
    let characters       = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let charactersLength = characters.length;
    for ( let i = 0; i < length; i++ ) {
        result += characters.charAt(Math.floor(Math.random() * charactersLength));
    }
    return result;
};
Models.get_profile_content = function($http,$rootScope,$routeParams,call_back,member_id=false){
    let user_id = "";
    if (member_id){
        user_id = $routeParams.member_id;
    }
    else{
        user_id = $routeParams.user_id;
    }
    let logged_user_id = "";
    if ($rootScope.basic_info.logged_user_id !== undefined){
        if (member_id){
            logged_user_id = $rootScope.basic_info.logged_user.member_id;
        }
        else{
            logged_user_id = $rootScope.basic_info.logged_user.user_id;
        }

    }
    if (user_id === logged_user_id){
        let logged_user = $rootScope.basic_info.logged_user;
        call_back(logged_user);
    }
    else{
        Models.request_sender($http,"get","controller_info",function (data) {
            call_back(data);
        },["'"+user_id+"'",member_id]);
    }
};
Models.current_window_load_id = "";
Models.scroll_finish = function (dependency_or_element=window,call_back,window_scroll = true) {
    if (window_scroll){
        $(window).on("scroll",function(e){
            if ($(dependency_or_element).length){
                if($(window).scrollTop() + $(window).height() + 2 >= $(document).height()) {
                    call_back();
                }

            }

        });
    }
    else{
        altair_helpers.custom_scrollbar($(dependency_or_element),function () {
            call_back();
        })
    }

};

Models.deleter = function ($http,$rootScope,table_name,id,call_back) {
    let controller_type = Models.logged_user_type($rootScope);
    if (controller_type !== "system_designer"){
        Models.delete_confirm(function () {
            let form_content = $(".modal-with-delete-reason");
            let password = form_content.find("[name='password']").val();
            let reason = form_content.find("[name='reason']").val();
            let password_confirm_data = {
                data:{
                    password:password,
                    reason:reason,
                }
            };
            Models.request_sender($http,"get","password_checker",function (response) {
                if (response.status){
                    Models.request_sender($http,"other","deleter",function (data) {
                        call_back(data);
                        if (data.status){
                            let delete_type = "";
                            if (table_name === "show_rooms"){
                                delete_type = "show_room_delete";
                            }
                            else if (table_name === "branches"){
                                delete_type = "branch_delete";
                            }
                            else if (table_name === "controllers"){
                                delete_type = "admin_delete";
                            }


                            password_confirm_data.data.table_name = table_name;
                            password_confirm_data.data.affected_id = id;
                            password_confirm_data.data.delete_type = delete_type;
                            Models.request_sender($http,"post","add_delete_reason",function (reason_response) {
                                if(reason_response.status){

                                }
                            },[],password_confirm_data);
                        }
                    },["'"+table_name+"'",id]);
                }
            },[],password_confirm_data);

        },function () {

        },{onModalShow:function (modal) {
                $(".modal-with-delete-reason").css({"font-size":"14px"});
                Models.init_requirement();
                altair_uikit.reinitialize_grid_margin();
            }});
    }
    else{
        Models.confirm(function () {
            Models.request_sender($http,"other","deleter",function (data) {
                call_back(data);
            },["'"+table_name+"'",id]);
        })

    }





};


Models.tag_chooser = function ($http,$scope,call_back,options,$rootScope=null) {

    let default_options = {
        class_name:".tag-chooser",
        data_list:[],
        editable:true,
        selectize_options:{},
        default_value:0,
        type:null,
        multiple:false,
        onAdd:function () {},
        onDelete:function () {},
        onChange:function () {},
        onInitialize:function () {},
    };
    Object.assign(default_options,options);
    let multiple = default_options.multiple;
    $(default_options.class_name).not(".active").each(function () {
        let list = [];
        let tag_chooser = $(this);
        tag_chooser.addClass("active");
        let action = {};
        action.show_add_button = function() {
            tag_chooser.find(".add").removeClass("uk-hidden");
            tag_chooser.find(".delete").addClass("uk-hidden");
        };
        action.show_delete_button = function () {
            tag_chooser.find(".add").addClass("uk-hidden");
            tag_chooser.find(".delete").removeClass("uk-hidden");
        };
        action.hide_buttons = function () {
            tag_chooser.find(".add").addClass("uk-hidden");
            tag_chooser.find(".delete").addClass("uk-hidden");
        };
        let close_plugin = {};
        if (default_options.multiple){
            close_plugin.remove_button = {
                label: ''
            }
        }

        let selectize_options = {
            multiple:default_options.multiple,
            plugins:close_plugin,
            onInitialize:function () {
                let instance = this;
                function get_tags(tag_call_back) {
                    if ($rootScope){
                        Models.get_tags($http,$rootScope,default_options.type,function (data) {
                            tag_call_back(data);
                        })
                    }
                    else{
                        Models.request_sender($http,"get","tags",function (data) {
                            if (data.status){
                                tag_call_back(data.find_data);
                            }
                        },["'"+default_options.type+"'"])
                    }
                }
                if (default_options.type){
                    get_tags(function (data) {
                        let data_list = data;
                        for (let item of data_list){
                            let obj = {
                                value:item.id,
                                label:item.tag
                            };
                            instance.addOption(obj);
                            list.push(obj);
                        }

                        //// set default
                        if (default_options.default_value){
                            if (multiple){
                                for (let item of default_options.default_value){
                                    instance.addItem(item);
                                }
                            }
                            else{
                                instance.setValue(default_options.default_value,"silent");
                            }

                        }
                        call_back(instance);
                        default_options.onInitialize(instance);

                    })
                }
                else{
                    if (default_options.default_value){
                        if (multiple){
                            for (let item of default_options.default_value){
                                this.addItem(item);
                            }
                        }
                        else{
                            this.setValue(default_options.default_value,"silent");
                        }

                    }
                    call_back(this);
                    default_options.onInitialize(instance);
                }


                action.selectize = this;
            },
            onChange:function (value) {
                default_options.onChange(value,this);
                if (default_options.editable){
                    if (value){
                        let items = this.items;
                        let total_selected = items.length;
                        let total_have = 0;
                        for (let item of items){
                            let search = Models.index_number(list,"value",item);
                            if (search !== -1){
                                total_have++;
                            }
                        }
                        if (total_selected === total_have){
                            action.show_delete_button();
                        }
                        else{
                            action.show_add_button();
                        }
                    }
                    else {
                        action.hide_buttons();
                    }
                }

            },


        };
        selectize_options.create = false;
        if (default_options.editable){
            selectize_options.create = function(input) {
                return {
                    value: input,
                    label: input,
                    new: true
                }
            };
        }
        Object.assign(selectize_options,default_options.selectize_options);

        let element = tag_chooser.find("select");


        if (!default_options.type) {
            list = default_options.data_list;
            selectize_options.options = list;
        }

        Models.custom_selectize(element,selectize_options);
        let parent = element;
        action.delete_tag = function () {
            let value = parent.val();
            if (value){
                let instance = action.selectize;
                let selected_items = instance.items;
                Models.confirm(function () {
                    let other = {
                        data: {
                            tags:selected_items
                        }
                    };
                    Models.request_sender($http,"other","tags_deleter",function (data) {
                        // console.log(data);
                        if (data.status){
                            let selectize = parent.get(0).selectize;
                            selectize.setValue("");
                            for ( let item of selected_items){
                                selectize.removeItem(item,"silent");
                                selectize.removeOption(item);
                            }
                            action.hide_buttons();
                            default_options.onDelete(parent);
                        }
                    },[],other,$scope);
                });

            }
        };
        action.add_tag = function () {
            let instance = action.selectize;
            let selected_items = instance.items;
            if (!default_options.type) {
                console.log("Type not found");
                return false;
            }
            let value = parent.val();
            if (value){
                // remove saved item in selected items
                let get_option_list = Models.get_list_from_selectize(instance);
                let unregister_tags = [];
                for (let item of selected_items){
                    let option_info = Models.custom_filter(get_option_list,"value",item);
                    if (option_info !== undefined){
                        let is_new = option_info.new;
                        if (is_new !== undefined){
                            unregister_tags.push(item);
                        }

                    }
                }
                let other = {
                    data:{
                        tags:unregister_tags
                    }
                };
                Models.request_sender($http,"post","add_tag",function (data) {
                    if (data.status){
                        let selectize = parent.get(0).selectize;
                        let update_data = data.data;
                        for (let info of update_data){
                            let update_tag = info.tag;
                            let update_id = info.id;
                            info.label = update_tag;
                            info.value = update_id;

                            selectize.updateOption(update_tag,info);
                            list.push(info);
                        }

                        selectize.refreshItems();
                        action.show_delete_button();
                        default_options.onAdd(parent);
                    }
                },["'"+default_options.type+"'"],other,$scope);
            }

        };
        tag_chooser.on("click",".add",function () {
            action.add_tag();
        });
        tag_chooser.on("click",".delete",function () {
            action.delete_tag();
        });
    });
};

Models.permission_part_id = function (part_name,$rootScope) {
    let permission_part_id = 0;
    let permission_parts = $rootScope.basic_info.permission_parts;
    if (permission_parts === undefined){
        Models.notify("Permission part not found");
    }
    else{
        let part_info = Models.filter_in_array(permission_parts,{label:part_name});
        if (part_info) {
            permission_part_id = part_info.id;
        }

    }
    return permission_part_id;
};
Models.edit_item_permission = function (part_name,$rootScope) {
    let permission = true;
    // let controller_type = Models.logged_user_type($rootScope);
    // if (controller_type === "system_designer"){
    //     permission = true;
    // }
    // else if (controller_type === "admin") {
    //     let user_permission_parts = $rootScope.basic_info.logged_user.permission_parts;
    //     if (user_permission_parts !== undefined){
    //         let part_id = Models.permission_part_id(part_name,$rootScope);
    //         if (part_id){
    //             let filter = Models.custom_filter(user_permission_parts,"value",part_id.toString());
    //             if (filter !== undefined){
    //                 permission = true;
    //             }
    //         }
    //         else{
    //             Models.notify("Part id not found");
    //         }
    //     }
    //     else{
    //         Models.notify("User permission not defined");
    //     }
    // }
    return permission;
};
Models.permission_of_part = function(part_name,$rootScope){
    let permission = false;
    let controller_type = Models.logged_user_type($rootScope);
    if (controller_type === "system_designer"){
        permission = true;
    }
    else if (controller_type === "admin") {
        let user_permission_parts = $rootScope.basic_info.logged_user.permission_parts;
        if (user_permission_parts !== undefined){
            let part_id = Models.permission_part_id(part_name,$rootScope);
            if (part_id){
                let filter = Models.filter_in_array(user_permission_parts,{value:part_id.toString()});
                if (filter){
                    permission = true;
                }
            }
        }
        else{
            Models.notify("User permission not defined");
        }
    }

    return permission;
};
Models.timeConverter = function (UNIX_timestamp){
    let a = new Date(UNIX_timestamp * 1000);
    let months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    let year = a.getFullYear();
    let month = months[a.getMonth()];
    let date = a.getDate();
    let hour = a.getHours();
    let min = a.getMinutes();
    let sec = a.getSeconds();
    let time = date + ' ' + month + ' ' + year + ' ' + hour + ':' + min + ':' + sec ;
    return time;
};
Models.readable_text = function(programing_text = "mahadi_hasan"){
    let clean = programing_text.replace(/([-]+|[_]+)/g, " ");
    let first_char = clean.substr(0,1).toUpperCase();
    let next_all_char = clean.substr(1,clean.length);
    let total = first_char+next_all_char;
    return total;

};
Models.page_title_generator = function ($location,$scope,$rootScope) {
    let page_name = Models.page_name($location,[2]);
    let basic_info = $rootScope.basic_info;
    let software_info = {};
    if (basic_info !== undefined){
        software_info = basic_info.software_info;
    }
    let title = software_info.title;
    if (page_name !== ""){
        if (page_name !== "home" && page_name !== "index" ){
            let splits = page_name.split("/");
            let refine_parts = [];
            for (let part of splits){
                let clean = part.replace(/([-]+|[_]+)/g, " ");
                let first_char = clean.substr(0,1).toUpperCase();
                let next_all_char = clean.substr(1,clean.length);
                let total = first_char+next_all_char;
                refine_parts.push(total);
            }

            title = refine_parts.join(" | ");
        }
    }


    $("title").html(title);
};

Models.tree = function (element,options={}) {
    let defaults = {
        'exchange_option': false,
        'add_option': true,
        'edit_option': false,
        'delete_option': true,
        'confirm_before_delete': false,
        'animate_option': false,
        'fullwidth_option': false,
        'align_option': 'center',
        'drag_disabled': false,
    };
    $.extend(defaults,options);
    return $(element).tree_structure(defaults);
};

Models.get_root_workers = function ($http,$type,call_back) {
    Models.request_sender($http,"get","workers",function (data) {
        if (data.find_data !== undefined){
            // console.log(data);
            call_back(data.find_data);
        }
    },["'"+$type+"'"])
};
Models.estimate_worker_type = function (type,$rootScope) {
    let basic_info = $rootScope.basic_info;
    if (basic_info !== undefined){
        let estimate_worker_types = basic_info.estimated_worker_types;
        let estimate_type = estimate_worker_types[type];
        if (estimate_type === undefined){
            return false;
        }
        return estimate_type;
    }
    return false;
};
Models.get_workers = function ($http,type,call_back,option={}) {
    let default_option = {
        exclude:"",
        include:""
    };
    Object.assign(default_option,option);
    Models.request_sender($http,"get","workers",function (data) {
        if (data.find_data !== undefined){
            call_back(data.find_data);
        }
    },["'"+type+"'","'"+default_option.exclude+"'","'"+default_option.include+"'"]);
};

Models.get_mpo_list = function($http,$rootScope,call_back){
    if ($rootScope.mpo_list !== undefined){
        call_back($rootScope.mpo_list);
    }
    else{
        Models.request_sender($http,"get","higher_position_worker",function (data) {
            if (data.find_data !== undefined){
                $rootScope.mpo_list = data.find_data;
                call_back(data.find_data);
            }
        },[true,true]);
    }
};
Models.get_worker_childes = function ($http,parent_id,call_back) {
    Models.request_sender($http,"get","worker_childes",function (data) {
        if (data.find_data !== undefined){
            call_back(data.find_data);
        }
    },["'"+parent_id+"'"]);
};

Models.user_tree = function (user_id,$http,call_back) {
    let demo_user = {
        "user_id":"000000000000",
        "image":"static/app/assets/img/default/profile.png",
        "name":"Company"
    };
    let tree = [];
    if (user_id === undefined){
        Models.get_root_workers($http,"ZSM",function (data) {
            demo_user['stalk'] = data;
            tree.push(demo_user);
            call_back(tree);

        });
    }

};
Models.round = function(amount){
        amount = Number(amount);
    let round = Math.floor(amount);
    let round_amount = Models.amount(amount-round);
    let obj = {
        amount: Models.amount(round),
        round_amount:round_amount
    };
    return obj;
};
Models.amount = function(amount){
    let number = Number(amount);
        number = number.toFixed(2);
        number = Number(number);
    return number;
};
Models.flat_rate_in_form = function () {
    let return_object = {};
    return_object.calculation = function() {
        let trade_price = Number($("[name='trade_price']").val());
        /// get discount
        let discount = Number($("[name='discount']").val());
        let discount_type = "flat";
        let discount_attr = $(".discount-type button.uk-active").attr("data-type");
        if (discount_attr){
            discount_type = discount_attr;
        }
        if(discount_type === "percent"){
            discount = (trade_price*discount)/100;
        }

        // get vat
        let vat = Number($("[name='vat']").val());
        let vat_type = "flat";
        let vat_attr = $(".vat-type button.uk-active").attr("data-type");
        if (vat_attr){
            vat_type = vat_attr;
        }
        if (vat_type === "percent"){
            vat = (trade_price*vat)/100;
        }
        let flat_rate = (trade_price-discount)+vat;
        flat_rate = Models.amount(flat_rate);
        $("[name='flat_rate']").val(flat_rate);
        return flat_rate;
    };
    $("#page_content").on("keyup paste click ","[name='trade_price'],[name='discount'],[name='vat'],.vat-type button,.discount-type button",function () {
        // console.log("this");
        let flat_rate = return_object.calculation();
    });
    return return_object;

};
Models.get_chemists = function ($http,call_back,worker_id="") {
    Models.request_sender($http,"get","chemists",function (data) {
        if (data.find_data !== undefined){
            call_back(data.find_data);
        }
    },["'"+worker_id+"'"])
};
Models.get_items = function ($http,$rootScope,call_back) {
    if ($rootScope.items !== undefined){
        call_back($rootScope.items);
    }
    else{
        Models.request_sender($http,"get","items",function (data) {
            if (data.find_data !== undefined){
                call_back(data.find_data);
                $rootScope.items = data.find_data;
            }
        })
    }

};
Models.get_tags = function ($http,$rootScope,type,call_back) {
    if ($rootScope.tags !== undefined){
        call_back($rootScope.tags);
    }
    else{
        Models.request_sender($http,"get","tags",function (data) {
            if (data.find_data !== undefined){
                call_back(data.find_data);
                $rootScope.tags = data.find_data;
            }
        },["'"+type+"'"])

    }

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

Models.get_date_in_timestamp = function (time_date) {
    let split = time_date.split(" ");
    let date = split[0];
    return date;
};

Models.get_item_batches = function ($http,item_id,$rootScope,call_back) {
    Models.get_items($http,$rootScope,function (data) {
        let item = Models.custom_filter(data,"item_id",item_id);
        if (item !== undefined){
            let batches = item.batches;
            if (batches !== undefined){
                call_back(batches);
            }
            else{
                Models.notify("Batches not found!");
            }
        }
    });
};


Models.put_data_in_service = function ($scope,data,service,call_back=function () {}) {
    $(service).data(data);
    let bangla_switch = Models.bangla_switch();
    let item_id = data.item_id;
    let rate = Number(data.selling_price);
    let commission = Number(data.sale_commission_amount);
    let vat = Number(data.vat_amount);
    if ($scope.doc_type === "bill"){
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
    if(Models.connection){
        if (selected_user_id !== ""){
            Models.get_document_save_users($scope.root,function (users) {
                let selected_user = Models.filter_in_array(users,{user_id:selected_user_id});
                if (selected_user){
                    let user_wise_data = selected_user.user_wise_data;
                    let item = Models.filter_in_array(user_wise_data,{item_id:item_id});
                    if (item){
                        let item_info = item.item_info;
                        let user_wise_rate = item_info.rate;
                        let user_wise_commission = item_info.commission;
                        let user_wise_quantity = item_info.quantity;
                        let user_wise_unit_id = item_info.unit_id;
                        if (bangla_switch){
                            user_wise_rate = Models.number_conversion(user_wise_rate,"e2b");
                            user_wise_quantity = Models.number_conversion(user_wise_quantity,"e2b");
                            user_wise_commission = Models.number_conversion(user_wise_commission,"e2b");
                        }
                        if (!offer_price){
                            rate = user_wise_rate;
                        }
                        commission = user_wise_commission;

                        let unit_selectize = $(service).find(".document-service-unit").get(0).selectize;
                        unit_selectize.setValue(user_wise_unit_id);
                        quantity_input.val(user_wise_quantity);

                    }
                    else{
                        Models.request_sender($scope.http,"get","user_wise_item",function (response) {

                            if (response.item_id !== undefined){
                                let item_info = response.item_info;
                                let user_wise_rate = item_info.rate;
                                let user_wise_commission = item_info.commission;
                                let user_wise_quantity = item_info.quantity;
                                let user_wise_unit_id = item_info.unit_id;
                                if (bangla_switch){
                                    user_wise_rate = Models.number_conversion(user_wise_rate,"e2b");
                                    user_wise_quantity = Models.number_conversion(user_wise_quantity,"e2b");
                                    user_wise_commission = Models.number_conversion(user_wise_commission,"e2b");
                                }
                                if (!offer_price){
                                    rate = user_wise_rate;
                                }
                                commission = user_wise_commission;

                                let unit_selectize = $(service).find(".document-service-unit").get(0).selectize;
                                unit_selectize.setValue(user_wise_unit_id);
                                quantity_input.val(user_wise_quantity);

                                commission_input.val(user_wise_commission);
                                rate_input.val(rate);
                                // append new item info
                                let index_of_user = Models.index_number(users,"user_id",selected_user_id);
                                if (index_of_user !== -1){
                                    $scope.root.document_save_users[index_of_user].user_wise_data.push(response);

                                }

                            }
                        },["'"+selected_user_id+"'","'"+item_id+"'","'"+$scope.doc_type+"'"]);
                    }
                }
            })
        }
    }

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

Models.is_divisional = function(divisional_amount, division_by){
    let result = false;
    if (Number(division_by)){
        result = true;
    }
    return result;
};

Models.flat_price = function(quantity,price,flat_quantity){
    let result = 0;
    let total_price = quantity * price;
    if (Models.is_divisional(total_price,flat_quantity)){
        result = total_price / flat_quantity;
    }
    else{
        result = total_price;
    }

    return result;
};

Models.flat_quantity = function(){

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

Models.is_divisional = function(divisional_amount,division_by){
    let result = false;
    if (division_by > 0){
        result = true;
    }
    return result;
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
        branch_id:"",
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
        courier_charge:0,
        weight_per_unit:0,
        tax_account_id:item_info.tax_account_id,
        bonus_quantity:0,
        bonus_amount:0,
        cash_back:0,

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
            return_object.weight_per_unit = Number(item_info.weight_per_unit);
            return_object.branch_id = item_info.branch_id;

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
            let item_bonus_rules = item_info.bonus_rules;
            if (item_bonus_rules.length){
                if (item_info.promotion_category === "manual"){
                    for(let rule of item_info.bonus_rules){
                        if (rule.sale_quantity <= return_object.flat_quantity){
                            rule_of_bonus = rule;
                            break;
                        }
                    }
                }
                else{
                    rule_of_bonus = item_info.bonus_rules[0];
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


        // labor cost
        let labor_cost_amount = item_info.sale_labor_cost_amount;
        let labor_cost_type = item_info.sale_labor_cost_type;
        if (service_item){
            if ($scope.doc_type === "bill"){
                labor_cost_amount = item_info.purchase_labor_cost_amount;
                labor_cost_type = item_info.purchase_labor_cost_type;
            }
        }

        return_object.labor_cost_type = labor_cost_type;
        return_object.labor_cost_amount = labor_cost_amount;

        if (labor_cost_type === "percent"){
            labor_cost_amount = (line_total*labor_cost_amount)/100;

        }
        else{
            labor_cost_amount = return_object.flat_quantity * labor_cost_amount;
        }
        labor_cost_amount = Models.amount(labor_cost_amount);
        return_object.labor_cost = labor_cost_amount;

        // commission
        let commission_amount;
        if (service_item){
            commission_amount = service_item.find("[name='commission[]']").val();
        }
        else{
            commission_amount = Number(item_info.sale_commission_amount);
        }
        commission_amount = Models.number_conversion(commission_amount,"b2e");
        let commission_type = item_info.sale_commission_type;
        if (service_item){
            if ($scope.doc_type === "bill"){
                commission_type = item_info.purchase_commission_type;
            }
        }
        return_object.commission_amount = commission_amount;

        if (commission_type === "percent"){
            commission_amount = (line_total*commission_amount)/100;
        }
        else{
            commission_amount = return_object.flat_quantity * commission_amount;
        }
        commission_amount = Models.amount(commission_amount);
        if (service_item){
            service_item.find("[name='total_commission[]']").val(Models.number_conversion(commission_amount,"e2b"));
        }
        return_object.commission = commission_amount;
        return_object.commission_type = commission_type;

        // vat
        let vat_amount = item_info.vat_amount;
        return_object.vat_amount = vat_amount;
        let vat_type = item_info.vat_type;
        if (vat_type === "percent"){
            vat_amount = (line_total*vat_amount)/100;
        }
        vat_amount = Models.amount(vat_amount);
        return_object.vat = vat_amount;
        return_object.vat_type = vat_type;
        if (service_item){
            service_item.find("[name='total_vat[]']").val(Models.number_conversion(vat_amount,"e2b"));
        }
        let grand_total = (line_total + labor_cost_amount + vat_amount) - commission_amount;
        return_object.grand_total = grand_total;

        return_object.cash_back = grand_total * item_info.cash_back / 100;
        return_object.grand_line_total = grand_total;
        if (Models.is_divisional(grand_total,quantity)){
            return_object.rate_per_unit = grand_total / quantity;
        }
        if (!service_item && with_offer_price && Number(item_info.offer_price) > 0){
            let selling_price_calculation = this.item_line_total_calculation(item_info,$scope,service_item,false);
            let selling_price_grand_total = selling_price_calculation.grand_total;
            let line_discount = selling_price_grand_total - grand_total;
            return_object.discount = line_discount;
            return_object.name = item_info.name;
        }
    }
    return return_object;
};

Models.invoice_bill_calculation = function ($scope,pos=false,items=[],full_data=false) {
    let return_object = {};
    return_object.calculation = function (calculate_force=false) {

        let grand_total = 0;
        let net_payable_amount = 0;
        let round_amount = 0;

        $(".service-item").each(function () {
            let service_item = $(this);
            let cod_status = service_item.find("[type='checkbox']").prop("checked");
            if (cod_status){
                grand_total += Number(service_item.find("[name='rate[]']").val());
            }

            grand_total += Number(service_item.find("[name='charge[]']").val());
        });

        grand_total = Models.amount(grand_total);

        net_payable_amount = grand_total;
        /// action for round figure of net payable amount
        let round_info = Models.round(net_payable_amount);
        round_amount = round_info.round_amount;
        net_payable_amount = round_info.amount;
        let calculate_object = {
            grand_total:grand_total,
            net_payable_amount:net_payable_amount,
            round_amount:round_amount,

        };

        $(".net_payable_amount span").html(Models.number_conversion(calculate_object.net_payable_amount,"e2b"));

        Models.update_inputs();

        return calculate_object;
    };

    $("#page_content").on("keyup paste","#document_form [name='rate[]'],[name='charge[]']",function (e) {
        let selectize_parent = $(this).closest(".selectize-control");
        if (!selectize_parent.length){
            return_object.calculation();
        }

    });
    $("#page_content").on("ifChanged","#document_form .service-item [type='checkbox']",function (e) {
        return_object.calculation();

    });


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

Models.change_calculation = function ($scope,items=[],full_data=false) {
    let return_object = {};
    let document_info = $('#document_edit_form').data();
    return_object.calculation = function () {
        let total_transport_cost = 0;
        let grand_total = 0;
        let delivered_total = 0;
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

        if (document_info.items !== undefined){
            let items = document_info.items;

            $(".decision-row").each(function () {
                let service_item = $(this);
                let checkbox = service_item.find("[type='checkbox']");
                let item_id = checkbox.attr("data-item-id");
                let check_status = checkbox.prop("checked");
                let item_info = Models.filter_in_array(items,{item_id:item_id});
                if (item_info && check_status){
                    let next_change_row = service_item.next(".change-row");
                    let rate = item_info.rate;
                    let quantity = next_change_row.find("[name='change_quantity[]']").val();
                    let line_total = rate * quantity;
                    delivered_total += line_total;
                    next_change_row.find("[name='total']").val(line_total);
                }
            });
        }
        else{
            Models.notify("Items data undefined in preview element");
        }


        // total transport cost
        let transport_cost_calculation = Models.transport_cost_calculation();
        total_transport_cost = transport_cost_calculation.total;

        // grand total
        grand_total = actual_total_price - delivered_total;
        grand_total = Models.amount(grand_total);

        /// action for round figure of net payable amount
        let round_info = Models.round(grand_total);
        round_amount = round_info.round_amount;
        net_payable_amount = round_info.amount;
        let calculate_object = {
            delivered_total:delivered_total,
            changed_total:actual_total_price,
            grand_total:grand_total,
            net_payable_amount:net_payable_amount,
            round_amount:round_amount,
            due_day:0,
            note:"",
        };

        $(".changed_total span").html(Models.number_conversion(calculate_object.changed_total,"e2b"));
        $(".delivered_total span").html(Models.number_conversion(calculate_object.delivered_total,"e2b"));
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

    $("#page_content").on("keyup paste","[name='change_quantity[]']",function () {
        if (document_info.items !== undefined) {
            let items = document_info.items;
            let row_elem = $(this).closest(".change-row");
            let prev_row= row_elem.prev("tr");
            let checkbox = prev_row.find("[type='checkbox']");
            let item_id = checkbox.attr("data-item-id");
            let item_info = Models.filter_in_array(items,{item_id:item_id});
            if (item_info){
                let before_quantity = item_info.adjustable_quantity;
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

Models.convertNumberToWords = function(amount) {
    let words = new Array();
    words[0] = '';
    words[1] = 'One';
    words[2] = 'Two';
    words[3] = 'Three';
    words[4] = 'Four';
    words[5] = 'Five';
    words[6] = 'Six';
    words[7] = 'Seven';
    words[8] = 'Eight';
    words[9] = 'Nine';
    words[10] = 'Ten';
    words[11] = 'Eleven';
    words[12] = 'Twelve';
    words[13] = 'Thirteen';
    words[14] = 'Fourteen';
    words[15] = 'Fifteen';
    words[16] = 'Sixteen';
    words[17] = 'Seventeen';
    words[18] = 'Eighteen';
    words[19] = 'Nineteen';
    words[20] = 'Twenty';
    words[30] = 'Thirty';
    words[40] = 'Forty';
    words[50] = 'Fifty';
    words[60] = 'Sixty';
    words[70] = 'Seventy';
    words[80] = 'Eighty';
    words[90] = 'Ninety';
    amount = amount.toString();
    let atemp = amount.split(".");
    let number = atemp[0].split(",").join("");
    let n_length = number.length;
    let words_string = "";
    if (n_length <= 9) {
        let n_array = new Array(0, 0, 0, 0, 0, 0, 0, 0, 0);
        let received_n_array = new Array();
        for (let i = 0; i < n_length; i++) {
            received_n_array[i] = number.substr(i, 1);
        }
        for (let i = 9 - n_length, j = 0; i < 9; i++, j++) {
            n_array[i] = received_n_array[j];
        }
        for (let i = 0, j = 1; i < 9; i++, j++) {
            if (i == 0 || i == 2 || i == 4 || i == 7) {
                if (n_array[i] == 1) {
                    n_array[j] = 10 + parseInt(n_array[j]);
                    n_array[i] = 0;
                }
            }
        }
        value = "";
        for (let i = 0; i < 9; i++) {
            if (i == 0 || i == 2 || i == 4 || i == 7) {
                value = n_array[i] * 10;
            } else {
                value = n_array[i];
            }
            if (value != 0) {
                words_string += words[value] + " ";
            }
            if ((i == 1 && value != 0) || (i == 0 && value != 0 && n_array[i + 1] == 0)) {
                words_string += "Crores ";
            }
            if ((i == 3 && value != 0) || (i == 2 && value != 0 && n_array[i + 1] == 0)) {
                words_string += "Lakhs ";
            }
            if ((i == 5 && value != 0) || (i == 4 && value != 0 && n_array[i + 1] == 0)) {
                words_string += "Thousand ";
            }
            if (i == 6 && value != 0 && (n_array[i + 1] != 0 && n_array[i + 2] != 0)) {
                words_string += "Hundred and ";
            } else if (i == 6 && value != 0) {
                words_string += "Hundred ";
            }
        }
        words_string = words_string.split("  ").join(" ");
    }
    return words_string;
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
Models.get_list_from_selectize = function (instance) {
    let list = [];
    // refine options as list
    let options = instance.options;
    if (options !== undefined){
        for (let x in options){
            let item = options[x];
            list.push(item);
        }
    }
    return list;

};

Models.get_selected_items_from_selectize = function (instance) {
    let list = [];
    // refine items as list
    let options = instance.items;
    if (options !== undefined){
        for (let x in options){
            let item = options[x];
            list.push(item);
        }
    }
    return list;

};

Models.get_documents = function (document_type,type_option) {

};
Models.get_number = function (str) {
    let patt1 = /[0-9]/g;
    let matched = str.match(patt1);
    let result = 0;
    if (matched){
        result = Number(matched.join(""));
    }
    return result;
};
Models.get_string = function (str) {
    let patt1 = /[^0-9]/g;
    let matched = str.match(patt1);
    let result = "";
    if (matched){
        result = matched.join("");
    }
    return result;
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

Models.get_type_of_activities = function ($http,$rootScope,call_back) {
    if ($rootScope.type_of_activities !== undefined){
        call_back($rootScope.type_of_activities);
    }
    else{
        Models.request_sender($http,"get","type_of_activities",function (data) {
            $rootScope.type_of_activities = data;
            call_back(data);
        });
    }
};

Models.activity_template = function (data,$rootScope) {
    let input = data;
    let type_of_activities = $rootScope.type_of_activities;
    let action = input.action;
    if (type_of_activities !== undefined){
        let filter = Models.custom_filter(type_of_activities,"label",action);
        if(filter !== undefined){
            let action_name = filter.name;
            let template = $(".activity-template").html();

            let context = input;
            context.action_name = action_name;
            let compile = Handlebars.compile(template)(context);
            return compile;
        }
    }
};
Models.compiler = function (html,data) {
    let template_name = Handlebars.compile(html)(data);
    return template_name;
};

Models.unique_array = function (a) {
    for(let i=0; i<a.length; ++i) {
        for(let j=i+1; j<a.length; ++j) {
            if(a[i] === a[j])
                a.splice(j--, 1);
        }
    }
    return a;
};


Models.document_helper_suggester = function (type,input_field,$scope,$http,document_type=false,document_sub_type=false) {
    $(input_field).suggest([],{
        onKeyDown:function (element,before_source,e) {
            let that = this;
            if (e.which !== 8){
                let value = $(element).val();
                let search = Models.search_in_array(before_source,value);
                let value_of_document_type;
                let value_of_document_sub_type;
                if (document_type){
                    value_of_document_type = "'"+document_type+"'";
                }
                else{
                    value_of_document_type = "'"+$scope.doc_type+"'";
                    if ($scope.doc_type === undefined){
                        value_of_document_type = "''";
                    }
                }
                if (document_sub_type){
                    value_of_document_sub_type = "'"+document_sub_type+"'";
                }
                else{
                    value_of_document_sub_type = "'"+$scope.document_sub_type+"'";
                    if ($scope.document_sub_type === undefined){
                        value_of_document_sub_type = "''";
                    }
                }

                if (!search.length){
                    let parameters = ["'"+type+"'","''",value_of_document_type,value_of_document_sub_type,true];

                    Models.request_sender($http,"get","document_helpers",function (data) {
                        // console.log(data);
                        if (data.status){
                            let find_data = data.find_data;
                            if (find_data !== undefined){
                                let suggetions =  [];
                                for (let item of find_data){
                                    suggetions.push(item.value);
                                }
                                that.addOptions(suggetions);
                            }
                        }
                    },parameters,{data:{value:value}});
                }

            }
            /// hide delete button
            element = $(element);
            let parent = element.closest(".suggest-input");
            let delete_button = parent.find(".delete");
            delete_button.addClass("uk-hidden");

        },
        onAccept:function (element,source) {
            let that = this;
            autosize.update($(element));
            element = $(element);
            let value = element.val();
            let parent = element.closest(".suggest-input");
            let before_delete_button = parent.find(".delete");
            if (!before_delete_button.length){
                parent.append("<i class='material-icons delete' data-uk-tooltip='' title='Remove from template'>delete_forever</i>");
            }
            let delete_button = parent.find(".delete");
            delete_button.removeClass("uk-hidden");
            delete_button.click(function (e) {
                Models.confirm(function () {
                    let other = {
                        data:{
                            document_type:$scope.doc_type,
                            document_type_option:$scope.document_sub_type,
                            type:type,
                            value:value
                        }
                    };
                    Models.request_sender($http,"other","document_helper_delete",function (data) {
                        if (data.status){
                            // Models.notify("Deleted");
                        }else{
                            Models.notify("Delete failed");
                        }
                    },[],other);
                    that.deleteOption(value);
                    element.val("");
                    delete_button.addClass("uk-hidden");
                    autosize.update(element);
                })
            });

        }
    });
};

Models.scroll_by_document_service = function (element,duration=150,options={}) {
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
    content_element.scrollTo(service_item_element,duration,options);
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
Models.active_menu = function ($location,just_active=false) {
    let $sidebar_main = $('#sidebar_main');
    let page_name = Models.page_name($location,[2,3,4]);
    let root_page_name = Models.page_name($location);
    let elem = $(".menu_section li").children("a[href='"+page_name+"']");
    if (!elem.length){
        let elem_by_root = $(".menu_section li").children("a[href='"+root_page_name+"']");
        if (elem_by_root.length){
            elem = elem_by_root;
        }
    }
    if (root_page_name !== ""){
        elem.parent("li").addClass("act_item");
    }

    if (just_active){
        let parent = elem.parent(".submenu_trigger");
        if (!parent.length){
            $sidebar_main.find(".current_section").removeClass("current_section");
            $sidebar_main.find(".act_item").removeClass("act_item");
            elem.closest("li").addClass("act_item");
            altair_main_sidebar.active_menu();
        }

        if (parent.length === 0){
            $sidebar_main.find(".act_item").removeClass("act_item");
            elem.parent("li").addClass("act_item");
        }

        return;
    }

    $sidebar_main.find("a").click(function () {
        let parent = $(this).parent(".submenu_trigger");

        $(this).closest("ul").children("li").not(parent).each(function () {
            $(this).removeClass("act_item current_section");
            $(this).children("ul").children("li").each(function () {
                $(this).removeClass("act_item current_section");
                $(this).children("ul").children("li").removeClass("act_item current_section");
            });
        });
        $(this).closest("ul").closest("li").closest("ul").children("li").not($(this).closest("ul").closest("li")).each(function () {
            $(this).removeClass("act_item current_section");
            $(this).children("ul").children("li").removeClass("act_item current_section");

        });


        // if (!parent.length){
        //     $sidebar_main.find(".current_section").removeClass("current_section");
        //     $sidebar_main.find(".act_item").removeClass("act_item");
        //     $(this).closest("li").addClass("act_item");
        //     altair_main_sidebar.active_menu();
        //     console.log('yes')
        // }
        //
        // if (parent.length === 0){
        //     $sidebar_main.find(".act_item").removeClass("act_item");
        //     $(this).parent("li").addClass("act_item");
        // }


    });

};

Models.get_bank_cash_types = function ($http,$rootScope,call_bank){
    Models.get_basic_info($http,$rootScope,function (basic_info) {
        let bank_cash_types = basic_info.bank_cash_types;
        if (bank_cash_types !== undefined){
            call_bank(bank_cash_types);
        }
    })
};

Models.get_payment_modes = function ($http,$rootScope,call_bank){
    Models.get_basic_info($http,$rootScope,function (basic_info) {
        let payment_modes = basic_info.payment_modes;
        if (payment_modes !== undefined){
            //// remove auto payment mode option
            let auto_payment_index = Models.index_number(payment_modes,"label","auto_payment");
            if (auto_payment_index !== -1){
                payment_modes.splice(auto_payment_index,1);
            }
            call_bank(payment_modes);
        }
    })
};



Models.payment_details_switch = function (type_name,reconciliation_required=false) {
    let reconciliation_box = $(".reconciliation-box");
    let reconciliation = $(".reconciliation");
    let bank_details = $(".bank-details");
    let mobile_bank_details = $(".mobile-bank-details");
    let payment_switch = {
        init:function (type_name) {
            let that = this;
            let bank_reconciliation_checkbox = $("#bank_reconciliation");
            let mobile_bank_reconciliation_checkbox = $("#mobile_bank_reconciliation");
            if (type_name === "bank"){
                this.bank_details_on();
                if (reconciliation_required){
                    that.reconciliation_on();
                    bank_reconciliation_checkbox.iCheck("check");
                }
            }
            else if(type_name === "mobile_bank"){
                this.mobile_bank_details_on();
                if (reconciliation_required) {
                    that.reconciliation_on();
                    mobile_bank_reconciliation_checkbox.iCheck("check");
                }
            }
            else {
                this.all_off();
            }

            /// for bank reconciliation

            bank_reconciliation_checkbox.on("ifChecked",function () {
                that.reconciliation_on();
            });
            bank_reconciliation_checkbox.on("ifUnchecked",function () {
                that.reconciliation_off();
            });

            // for mobile bank reconciliation
            mobile_bank_reconciliation_checkbox.on("ifChecked",function () {
                that.reconciliation_on();
            });
            mobile_bank_reconciliation_checkbox.on("ifUnchecked",function () {
                that.reconciliation_off();
            });



        },
        all_off:function () {
            this.reconciliation_box_off();
            this.reconciliation_off();
            this.bank_details_off();
            this.mobile_bank_details_off();
        },
        reconciliation_box_off:function () {
            reconciliation_box.addClass("uk-hidden");
        },
        reconciliation_off:function () {
            reconciliation.addClass("uk-hidden");
        },
        bank_details_off:function () {
            bank_details.addClass("uk-hidden");
        },
        mobile_bank_details_off:function () {
            mobile_bank_details.addClass("uk-hidden");
        },
        bank_details_on:function () {
            this.all_off();
            reconciliation_box.removeClass("uk-hidden");
            bank_details.removeClass("uk-hidden");
        },
        mobile_bank_details_on:function () {
            this.all_off();
            reconciliation_box.removeClass("uk-hidden");
            mobile_bank_details.removeClass("uk-hidden");
            altair_uikit.reinitialize_grid_margin();
        },
        reconciliation_on:function () {
            reconciliation.removeClass("uk-hidden");
            altair_uikit.reinitialize_grid_margin();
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
    if (status_label === "paid"){
        result = "uk-badge-success";
    }
    else if(status_label === "partial_paid"){
        result = "uk-badge-warning";
    }
    return result;
};

Models.recognition_status_class = function(status_label){
    let result = "uk-badge-danger";
    if (status_label === "done"){
        result = "uk-badge-success";
    }
    else if(status_label === "canceled"){
        result = "uk-badge-warning";
    }
    return result;
};

Models.delivery_status_class = function(status_label){
    let result = "uk-badge-danger";
    if (status_label === "delivered"){
        result = "uk-badge-success";
    }
    else if(status_label === "partial_delivered"){
        result = "uk-badge-warning";
    }
    else if(status_label === "canceled"){
        result = "uk-badge-info";
    }

    return result;
};


Models.remove_badge_class = function(element){
    $(element).removeClass("uk-badge-danger uk-badge-warning uk-badge-success");
};

Models.get_bank_cashes = function ($http,$rootScope,call_back,branch_id=null,customer_payments=false,self_account = false) {
    if (customer_payments){
        let other = {
            data:{
                customer_payments:true
            }
        };
        Models.request_sender($http,"get","bank_cashes",function (data) {
            if (data.data !== undefined){
                let bank_cashes = data.data;
                if (!self_account){
                    let new_bank_cashes = [];
                    for (let item of bank_cashes){
                        if (item.type !== "self"){
                            new_bank_cashes.push(item);
                        }
                    }
                    bank_cashes = new_bank_cashes;
                }
                call_back(bank_cashes);
            }

        },["'"+branch_id+"'"],other);
    }
    else{
        if ($rootScope.bank_cashes !== undefined){
            let bank_cashes = $rootScope.bank_cashes;
            if (!self_account) {
                bank_cashes = Models.filter_in_array($rootScope.bank_cashes,{type:'self'},true,true);
            }
            call_back(bank_cashes);
        }
        else{
            Models.request_sender($http,"get","bank_cashes",function (data) {
                if (data.data !== undefined){
                    let bank_cashes = data.data;

                    if (!self_account){
                        let new_bank_cashes = [];
                        for (let item of bank_cashes){
                            if (item.type !== "self"){
                                new_bank_cashes.push(item);
                            }
                        }
                        bank_cashes = new_bank_cashes;
                    }

                    call_back(bank_cashes);
                    $rootScope.bank_cashes = bank_cashes;
                }

            });
        }
    }

};
Models.get_bank_cashes_by_mode = function ($http,$rootScope,mode,call_back) {
    Models.get_bank_cashes($http,$rootScope,function (data) {
        let list = [];
        if (mode === "cash_on_delivery"){
            let cash_filter = Models.custom_filter(data,"type","cash",true);
            if (cash_filter !== undefined){
                list = list.concat(cash_filter);
            }
            mode = "bank";
        }

        let filter = Models.custom_filter(data,"type",mode,true);
        if (filter !== undefined){
            list = list.concat(filter);
        }

        call_back(list);
    })
};
Models.payment_selectize = function($http,$rootScope,options={}){
    let default_options = {
        onInitialize:function () {

        },
        element:".payment-method-selectize"
    };

    Object.assign(default_options,options);

    if (Models.connection){
        $(".reconciliation-box").removeClass("hidden");
    }
    else{
        $(".reconciliation-box").addClass("hidden");
    }

    Models.custom_selectize(default_options.element,{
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
Models.get_branches = function ($http,$rootScope,call_back) {
    if ($rootScope.branches !== undefined){
        call_back($rootScope.branches);
    }
    else{
        Models.request_sender($http,"get","branches",function (data) {
            if (data.find_data !== undefined){
                let branches = data.find_data;
                call_back(branches);
                $rootScope.branches = branches;
            }

        });
    }
};

Models.get_courier_pricing_rules = function ($http,$rootScope,call_back) {
    if ($rootScope.courier_pricing_rules !== undefined){
        call_back($rootScope.courier_pricing_rules);
    }
    else{
        Models.request_sender($http,"get","courier_pricing_rules",function (data) {
            if (data.find_data !== undefined){
                let courier_pricing_rules = data.find_data;
                call_back(courier_pricing_rules);
                $rootScope.courier_pricing_rules = courier_pricing_rules;
            }

        });
    }
};

Models.get_couriers = function ($http,$rootScope,call_back) {
    if ($rootScope.couriers !== undefined){
        call_back($rootScope.couriers);
    }
    else{
        Models.request_sender($http,"get","couriers",function (data) {
            if (data.find_data !== undefined){
                let couriers = data.find_data;
                call_back(couriers);
                $rootScope.couriers = couriers;
            }

        });
    }
};

Models.worker_territories = function ($http,worker_id,call_bank) {
    Models.request_sender($http,"get","worker_territories",function (data) {
        if (data.find_data !== undefined){
            call_bank(data.find_data);
        }
    },["'"+worker_id+"'"]);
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

        if (document_info.items !== undefined){
            let items = document_info.items;

            $(".decision-row").each(function () {
                let service_item = $(this);
                let checkbox = service_item.find("[type='checkbox']");
                let item_id = checkbox.attr("data-item-id");
                let check_status = checkbox.prop("checked");
                let item_info = Models.filter_in_array(items,{item_id:item_id});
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
            let item_id = checkbox.attr("data-item-id");
            let item_info = Models.filter_in_array(items,{item_id:item_id});
            if (item_info){
                let before_quantity = item_info.adjustable_quantity;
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

Models.css_load = function (url,call_back) {
    if ($("link[href='"+url+"']").length){
        let fns = {
            total_loop:0,
            check_load:function(load_call_back) {
                if (fns.total_loop > 10){
                    load_call_back();
                }
                else{
                    setTimeout(function () {
                        fns.total_loop += 1;
                        let loaded = $("link[href='"+url+"']").attr("loaded");
                        if (loaded !== undefined){
                            load_call_back();
                        }
                        else{
                            fns.check_load(function () {
                                load_call_back();
                            })
                        }
                    },1000);
                }

            }
        };

        fns.check_load(function () {
            call_back();

        })
    }
    else{
        let script = document.createElement('link');
        script.onload = function () {
            $("link[href='"+url+"']").attr("loaded",true);
            call_back();
        };
        script.rel = "stylesheet";
        script.media = "all";
        script.href = url;
        document.head.appendChild(script);
    }

};

Models.script_load = function (url,call_back) {
    function import_script(import_call_back) {
        let script = document.createElement('script');
        script.onload = function () {
            $("script[src='"+url+"']").attr("loaded",true);
            import_call_back();
        };
        script.src = url;

        document.body.appendChild(script);
    }

    if ($("script[src='"+url+"']").length){
        let loaded = $("script[src='"+url+"']").attr("loaded");
        if (loaded !== undefined){
            call_back();
        }
        else{
            import_script(function () {
                call_back();
            })
        }
    }
    else{
        import_script(function () {
            call_back();
        });
    }

};
Models.working_schedule_calendar_init = function () {
    let schedule_calender = {
        script_load:function (call_back) {
            Models.css_load("static/app/assets/js/plugins/Dynamic-Weekly-Scheduler-jQuery-Schedule/dist/jquery.schedule.css",function () {
                Models.script_load("static/app/assets/js/plugins/Dynamic-Weekly-Scheduler-jQuery-Schedule/dist/jquery.schedule.js",function () {
                    call_back();
                });
            });
        },
        init:function (element,options) {
            let default_options = {
                days: [
                    "Sun",
                    "Mon",
                    "Tue",
                    "Wed",
                    "Thu",
                    "Fri",
                    "Sat",

                ],
                periodDuration: 30,
                hour:12,
                onInit:function () {
                    let heading_offset_maintain = {
                        init:function () {
                            let fixed = false;
                            // $(".jqs").scroll(function () {
                            //     if (!fixed){
                            //         console.log(fixed);
                            //         let this_calender = $(this);
                            //         let heading = this_calender.find(".jqs-grid-head");
                            //         let position = heading.offset();
                            //         heading.css({
                            //             position: "fixed",
                            //             left:position.left+"px",
                            //             top:position.top+"px",
                            //         });
                            //         console.log({
                            //             position: "fixed",
                            //             left:position.left+"px",
                            //             top:position.top+"px",
                            //         });
                            //         fixed = true;
                            //     }
                            // });
                            let this_element = $(element);
                            let heading = this_element.find(".jqs-grid-head");
                            heading.wrap("<div class='jqs-head-wrap' />")
                        }
                    };
                    heading_offset_maintain.init();

                }
            };
            this.script_load(function () {
                Object.assign(default_options,options);
                // assign weekly calendar
                $(element).jqs(default_options);

            });
            return default_options;

        }

    };
    return schedule_calender;
};
Models.clipboard_init = function () {
    let clipboard = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/plugins/clipboard.js-master/dist/clipboard.min.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {};
            this.script_load(function () {
                Object.assign(default_options,options);
                // assign weekly calendar
                new ClipboardJS('.copy-btn');

            });
            return default_options;

        }

    };
    return clipboard;
};

Models.search_field_init = function (element) {
    let search_field = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/plugins/Live-Searching-Filtering-For-Large-Data-Sets-With-jQuery-Quick-Search-Plugin/src/jquery.quicksearch.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {
                onAfter:function () {
                    console.log(this);
                },
                delay:300
            };
            this.script_load(function () {
                Object.assign(default_options,options);

                // assign search field
                $(element).quicksearch('',default_options);

            });
            return default_options;

        }

    };
    return search_field;
};

Models.ck_editor_init = function (size = "small") {

    let ck_editor = {
        script_load:function (call_back) {
            if (size === 'big'){
                Models.script_load("static/app/bower_components/ckeditor/ckeditor.js",function () {
                    call_back();
                });
            }
            else{
                Models.script_load("static/app/assets/js/plugins/ckeditor/ckeditor.js",function () {
                    call_back();
                });
            }

        },
        init:function (options) {
            let default_options = {
                element:"ckeditor",
                referral_link: null,
                referral_option: false,
                template_params_option: false,
                template_params: [],
                anchor:true,
                onInit:function () {

                }
            };
            this.script_load(function () {
                Object.assign(default_options,options);
                // assign editor
                CKEDITOR.referral_link = default_options.referral_link;
                CKEDITOR.anchor = default_options.anchor;
                CKEDITOR.referral_option = default_options.referral_option;
                CKEDITOR.template_params_option = default_options.template_params_option;
                CKEDITOR.template_params = default_options.template_params;
                let instance = CKEDITOR.replace( default_options.element );
                default_options.onInit(instance);

            });
            return default_options;

        }

    };
    return ck_editor;
};
Models.template_params = function(){
    let template_params = [
        {
            label:"Company name",
            value:"{{company_name}}",
        },
        // {
        //     label:"Company logo",
        //     value:"{{company_logo}}",
        // },
        {
            label:"Total amount",
            value:"{{total_amount}}",
        },

        // {
        //     label:"Due amount",
        //     value:"{{due_amount}}",
        // },
        {
            label:"Issue date",
            value:"{{issue_date}}",
        },
        {
            label:"Document number",
            value:"{{document_number}}",
        },
        {
            label:"Branch name",
            value:"{{branch_name}}",
        },
        {
            label:"User name",
            value:"{{user_name}}",
        },
        {
            label:"Payment status",
            value:"{{payment_status}}",
        },
        {
            label:"Document type",
            value:"{{document_type}}",
        },
        {
            label:"Confirmation code",
            value:"{{confirmation_code}}",
        },

        {
            label:"Document sub type",
            value:"{{document_sub_type}}",
        },
        {
            label:"Document preview link",
            value:"{{document_preview_link}}",
        },

    ];
    return template_params;
};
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
                                    Models.request_sender($http,"get","item_units",function (response) {
                                        if (response.find_data !== undefined){
                                            let i = 0;
                                            for (let unit of response.find_data){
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
                                        }
                                        else{
                                            Models.notify("Item units data not found");
                                        }

                                    },["'"+that.item_id+"'"]);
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
                                            Models.insert_item_unit_data_by_response_in_offline(response,$rootScope);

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

Models.number_conversion = function(number,type="e2b"){
    if (!Models.bangla_switch()){
        type = "b2e";
    }
    let e2b={'0':'০','1':'১','2':'২','3':'৩','4':'৪','5':'৫','6':'৬','7':'৭','8':'৮','9':'৯','%':'%'};
    let b2e={};
    for(let x in e2b){
        b2e[e2b[x]]=x;
    }

    number=String(number);
    let exchange_type;
    if(type==="e2b"){
        exchange_type=e2b;
    }
    else if(type==="b2e"){
        exchange_type=b2e;
    }


     function getexchange(number) {
        let retStr = number;
        for (let x in exchange_type) {
            retStr = retStr.replace(new RegExp(x, 'g'), exchange_type[x]);
        }
        return retStr;
    }

    let converted_number=getexchange(number);
    if(type==="b2e"){
        if (Models.is_number(converted_number)){
            converted_number = Number(converted_number);
        }
    }
    return converted_number
};

Models.bangla_switch = function () {
    return 0;
};
Models.document_type_option_name = function (doc_type,doc_type_option,$rootScope) {
    let result = "";
    let basic_info = $rootScope.basic_info;
    if (basic_info !== undefined){
        let document_types = basic_info.document_types;
        if (document_types !== undefined){
            let doc_type_info = Models.custom_filter(document_types,"label",doc_type);
            if (doc_type_info !== undefined){
                let doc_type_options = doc_type_info.options;
                if (doc_type_options !== undefined){
                    let i = 0;
                    for (let x of doc_type_options){

                        let select_object = {
                            label:x.name,
                            value:x.label
                        };
                        if (x.label === doc_type_option){
                            result = x.name;
                        }
                        i++;
                    }
                }
                else{
                    Models.notify("Document type options undefined");
                }
            }
            else{
                Models.notify("Document type undefined");
            }
        }
    }
    return result;
};

Models.get_document_save_users = function ($rootScope,call_back) {
    if ($rootScope.document_save_users !== undefined){
        call_back($rootScope.document_save_users);
    }
    else{
        $rootScope.document_save_users = [];
        call_back([]);
    }
};


Models.get_document_save_items = function ($rootScope,call_back) {
    if ($rootScope.document_save_items !== undefined){
        call_back($rootScope.document_save_items);
    }
    else{
        $rootScope.document_save_items = [];
        call_back([]);
    }
};

Models.get_save_items = function ($rootScope,call_back) {
    if ($rootScope.save_items !== undefined){
        call_back($rootScope.save_items);
    }
    else{
        $rootScope.save_items = [];
        call_back([]);
    }
};

Models.get_save_admins = function ($rootScope,call_back) {
    if ($rootScope.save_admins !== undefined){
        call_back($rootScope.save_admins);
    }
    else{
        $rootScope.save_admins = [];
        call_back([]);
    }
};


Models.get_document_save_warehouse_items = function ($rootScope,call_back) {
    if ($rootScope.document_save_warehouse_items !== undefined){
        call_back($rootScope.document_save_warehouse_items);
    }
    else{
        $rootScope.document_save_warehouse_items = [];
        call_back([]);
    }
};

Models.get_document_save_warehouses = function ($rootScope,call_back) {
    if ($rootScope.document_save_warehouses !== undefined){
        call_back($rootScope.document_save_warehouses);
    }
    else{
        $rootScope.document_save_warehouses = [];
        call_back([]);
    }
};


Models.get_document_save_receipt_items = function ($http,$rootScope,call_back) {
    if ($rootScope.document_save_receipt_items !== undefined){
        call_back($rootScope.document_save_receipt_items);
    }
    else{
        Models.request_sender($http,"get","accounts_types_data",function (response) {
            if (response.find_data !== undefined){
                let list = response.find_data;
                $rootScope.document_save_receipt_items = list;
                call_back(list);
            }
            else{
                call_back([]);
            }
        });

    }
};


Models.get_save_accounts_maps= function ($rootScope,call_back) {
    if ($rootScope.save_accounts_maps !== undefined){
        call_back($rootScope.save_accounts_maps);
    }
    else{
        $rootScope.save_accounts_maps = [];
        call_back([]);
    }
};

Models.get_document_save_special_items = function ($rootScope,call_back) {
    if ($rootScope.document_save_special_items !== undefined){
        call_back($rootScope.document_save_special_items);
    }
    else{
        $rootScope.document_save_special_items = [];
        call_back([]);
    }
};

Models.get_document_save_transports = function ($rootScope,call_back) {
    if ($rootScope.document_save_transports !== undefined){
        call_back($rootScope.document_save_transports);
    }
    else{
        $rootScope.document_save_transports = [];
        call_back([]);
    }
};

Models.get_next_element = function(current_input,element_name="input",parent="body"){
    let inputs = $(parent).find(element_name);
    let index_number = -1;
    let result = null;
    inputs.filter(function (index) {
        if ($(current_input)[0] === this){
            index_number = index;
        }
    });
    if (index_number !== -1 && inputs[index_number + 1] !== undefined){
        result = inputs[index_number + 1];
    }
    return result;
};
Models.get_previous_element = function(current_input,element_name="input",parent="body"){
    let inputs = $(parent).find(element_name);
    let index_number = -1;
    let result = null;
    inputs.filter(function (index) {
        if ($(current_input)[0] === this){
            index_number = index;
        }
    });
    if (index_number !== -1 && inputs[index_number - 1] !== undefined){
        result = inputs[index_number - 1];
    }
    return result;
};


Models.tag_finder_input_suggest = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:null,
        type:"",
        parent_ids:[],
        element:".tag-finder"
    };
    Object.assign(default_options,options);
    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }

    function search(that,keyword,call_back=function () {}){
        let skip = 0;
        let key_data = $rootScope[default_options.key_name];
        let skip_data = key_data.skip;
        let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
        if (keyword_index !== -1){
            skip = skip_data[keyword_index].amount;
        }


        let other = {};
        Models.request_sender($http,"get","estimate_tags",function (response) {
            if (response.find_data !== undefined){
                let key_data = $rootScope[default_options.key_name];
                let skip_data = key_data.skip;
                let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
                if (keyword_index !== -1){
                    skip_data[keyword_index].amount += response.limit;
                }
                else{
                    skip_data.push({keyword:keyword,amount:response.limit});
                }

                key_data.items = key_data.items.concat(response.find_data);
                let suggetions =  [];
                for (let item of response.find_data){
                    suggetions.push(item.tag);
                }
                that.addOptions(suggetions);
                call_back();

            }
        },["'"+keyword+"'","'"+default_options.type+"'",skip,"'"+default_options.parent_ids+"'"],other);
    }

    let last_input_names = ["suffer_from[]","referred[]","advice[]"];
    $(default_options.element).not("[suggest-active]").suggest([],{
        onInitialize:function(elem){
            // altair_forms.textarea_autosize();
            $(elem).attr("suggest-active",true);

            let suggetions =  [];
            for (let item of $rootScope[default_options.key_name].items){
                suggetions.push(item.tag);
            }
            this.addOptions(suggetions);
        },
        onNotFound:function(element,before_source,e){
            let value = $(element).val();
            search(this,value,function () {

            });
            let parent = $(element).closest(".suggest-input");
            let delete_button = parent.find(".delete");
            delete_button.addClass("uk-hidden");
        },
        onFound:function(element,before_source,e){
            let value = $(element).val();
        },

        onTabResultNotFound:function(element,before_source,e){
            console.log("tab");
            if ($(element).closest(".line-item").length){
                let index = last_input_names.indexOf($(element).attr("name"));
                if (index !== -1){
                    Models.scroll_by_document_service($(element).closest(".line-item"));
                }
                let next_input = Models.get_next_element(element,"input","#invoice-form-content");
                if (next_input){
                    next_input.focus();
                }

            }
        },

        onKeyDown:function (element,before_source,e) {

        },
        onAccept:function (element,source) {
            let that = this;
            // autosize.update($(element));
            element = $(element);
            let value = element.val();
            let parent = element.closest(".suggest-input");
            let before_delete_button = parent.find(".delete");
            if (!before_delete_button.length){
                parent.append("<i class='material-icons delete' data-uk-tooltip='' title='Remove from template'>delete_forever</i>");
            }
            let delete_button = parent.find(".delete");
            delete_button.removeClass("uk-hidden");
            delete_button.click(function (e) {
                Models.confirm(function () {
                    let other = {
                        data:{
                            type:default_options.type,
                            tags:value,
                            delete_by_tag:true
                        }
                    };
                    Models.request_sender($http,"other","tags_deleter",function (data) {
                        if (data.status){
                            // Models.notify("Deleted");
                        }else{
                            Models.notify("Delete failed");
                        }
                    },[],other);
                    that.deleteOption(value);
                    element.val("");
                    delete_button.addClass("uk-hidden");
                    // autosize.update(element);
                })
            });

        }
    });

};

Models.controller_finder = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:null,
        parent_ids:[],
        element:".controller-finder",
        controller_type:null,
        designation:null,
        sale_reference:false,
        department:null,
        set_first:false,
        onChange:function () {

        },
        onInitialize:function () {

        },
        add_options:function (instance,options) {
            let groups = [];

            for (let item of options){
                item.label = item.name;
                item.value = item.user_id;
                instance.addOption(item);
                groups.push(item.user_type);
            }
            groups = Models.unique_array(groups);
            for (let group_name of groups){
                instance.addOptionGroup(group_name,{
                    value:group_name,
                    label:Models.readable_text(group_name),
                });
            }
        }
    };

    Object.assign(default_options,options);
    default_options.key_name += default_options.department + default_options.designation + default_options.controller_type;

    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }

    function search(that,keyword,call_back=function () {},default_controller_id=null){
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
        if (default_controller_id){
            other.data.controller_ids = default_controller_id;
        }
        if (default_options.designation){
            other.data.designation = default_options.designation;
        }

        if (default_options.department){
            other.data.department = default_options.department;
        }

        if (default_options.sale_reference){
            other.data.sale_reference = default_options.sale_reference;
        }

        



        Models.request_sender($http,"get","estimate_controllers",function (response) {
            if (response.find_data !== undefined){
                let key_data = $rootScope[default_options.key_name];
                let skip_data = key_data.skip;
                let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
                if (keyword_index !== -1){
                    skip_data[keyword_index].amount += response.find_data.length;
                }
                else{
                    skip_data.push({keyword:keyword,amount:response.find_data.length});
                }

                key_data.items = key_data.items.concat(response.find_data);

                default_options.add_options(that,response.find_data);


                call_back(response.find_data);

            }
        },["'"+keyword+"'",skip,"'"+default_options.controller_type+"'"],other);
    }

    Models.custom_selectize(default_options.element,{
        // create: function(input) {
        //     return {
        //         value: 'new',
        //         label: input,
        //         name: input,
        //         speciality: "",
        //     }
        // },
        optgroupField:"user_type",
        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            let that = this;
            let default_value = $(that.$input).attr("data-default-value");
            let items  = $rootScope[default_options.key_name].items;

            if (default_options.department){
                items = Models.filter_in_array(items,{
                    department:default_options.department
                },true);
            }

            if (!items.length){
                if (default_value !== undefined){
                    search(that,"",function () {
                        that.setValue(default_value);
                        default_options.onInitialize();
                    },default_value);
                }
                else{
                    search(that,"",function (items) {
                        if (default_options.set_first){
                            that.setValue(items[0].user_id);
                        }
                        default_options.onInitialize();
                    });
                }

            }
            else{

                default_options.add_options(that,items);
                that.setValue(default_value);


                if (default_options.set_first){
                    that.setValue(items[0].user_id);
                }
                default_options.onInitialize();
            }

            $(that.$wrapper).on("keyup","input",function (e) {
                let keyCode = e.keyCode || e.which;
                if ($(this).val() !== ''){
                    if (e.altKey && e.ctrlKey && keyCode === 78) {
                        e.preventDefault();
                        search(that,$(this).val());
                        // Ctrl+Alt+n pressed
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
                template += escape(data.label);
                template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.designation) + ''+'</span>';
                template += '</div>';
                return template;

            },
            item: function(data, escape) {
                let template = '<div class="item">';
                template += escape(data.label);
                template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.designation) + ''+'</span>';
                template += '</div>';
                return template;
            }
        },
    });
};

Models.customer_vendor_finder = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:"document_customer",
        element:".customer-finder",
        user_type:null,
        create:false,
        onChange:function () {

        },
        onInitialize:function () {

        },
        add_options:function (instance,options) {
            let groups = [];
            if (this.user_type){
                options = Models.filter_in_array(options,{
                    user_type:this.user_type == 'customer' ? 'customer' : 'marchent'
                },true);
            }

            for (let item of options){
                item.label = item.name;
                item.value = item.user_id;
                instance.addOption(item);
                groups.push(item.user_type);
            }
            groups = Models.unique_array(groups);
            for (let group_name of groups){
                instance.addOptionGroup(group_name,{
                    value:group_name,
                    label:Models.readable_text(group_name),
                });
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
        if (default_user_id){
            other.data.user_ids = default_user_id;
        }
        if (default_options.user_type){
            other.data.user_type = default_options.user_type;
        }


        Models.request_sender($http,"get","estimate_customer_vendors",function (response) {
            if (response.find_data !== undefined){
                let key_data = $rootScope[default_options.key_name];
                let skip_data = key_data.skip;
                let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
                if (keyword_index !== -1){
                    skip_data[keyword_index].amount += response.find_data.length;
                }
                else{
                    skip_data.push({keyword:keyword,amount:response.find_data.length});
                }

                key_data.items = key_data.items.concat(response.find_data);

                default_options.add_options(that,response.find_data);

                call_back();

            }
        },["'"+keyword+"'",skip],other);
    }

    let create = false;
    if (default_options.create){
        create = function(input) {
            return {
                value: input,
                label: input,
                company_name: input,
                mobile: "",
            }
        }
    }
    Models.custom_selectize(default_options.element,{
        create: create,
        optgroupField:"user_type",
        searchField: ['label','name','mobile'],
        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            let that = this;
            let default_value = $(that.$input).attr("data-default-value");
            let items  = $rootScope[default_options.key_name].items;
            if (!items.length){
                if (default_value !== undefined){
                    search(that,"",function () {
                        that.setValue(default_value);
                    },default_value);
                }
                else{
                    search(that,"");
                }

            }
            else{
                default_options.add_options(that,items);
                that.setValue(default_value);
            }

            $(that.$wrapper).on("keyup","input",function (e) {
                let keyCode = e.keyCode || e.which;
                if ($(this).val() !== ''){
                    if (e.altKey && e.ctrlKey && keyCode === 78) {
                        e.preventDefault();
                        search(that,$(this).val());
                        // Ctrl+Alt+n pressed
                        return false;
                    }
                }

            });
            default_options.onInitialize(that,default_options);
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

                if (default_options.user_type === "vendor"){
                    template += escape(data.company_name);
                    template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.mobile) ;

                    template += '</span>';
                }
                else{
                    template += escape(data.label);
                    template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.mobile) + ''+'</span>';
                }
                template += '</div>';
                return template;

            },
            item: function(data, escape) {
                let template = '<div class="item">';
                if (default_options.user_type === "vendor"){
                    template += escape(data.company_name);
                    template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.mobile) ;

                    template += '</span>';
                }
                else{
                    template += escape(data.label);
                    template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.mobile) + ''+'</span>';
                }
                template += '</div>';
                return template;
            }
        },
    });
};
Models.tag_finder = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:this.type+"_tag",
        element:".tag-finder",
        type:null,
        onChange:function () {

        }
    };
    Object.assign(default_options,options);
    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }

    function search(that,keyword,call_back=function () {},default_tag_id=null){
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
        if (default_tag_id){
            other.data.tag_ids = default_tag_id;
        }

        Models.request_sender($http,"get","estimate_tags",function (response) {
            if (response.find_data !== undefined){
                let key_data = $rootScope[default_options.key_name];
                let skip_data = key_data.skip;
                let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
                if (keyword_index !== -1){
                    skip_data[keyword_index].amount += response.find_data.length;
                }
                else{
                    skip_data.push({keyword:keyword,amount:response.find_data.length});
                }

                key_data.items = key_data.items.concat(response.find_data);

                for (let item of response.find_data){
                    item.label = item.tag;
                    item.value = item.id;
                    that.addOption(item);
                }
                call_back();

            }
        },["'"+keyword+"'",skip,"'"+default_options.type+"'"],other);
    }

    Models.custom_selectize(default_options.element,{
        create: function(input) {
            return {
                value: 'new',
                label: input,
                name: input,
            }
        },
        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            let that = this;
            let default_value = $(that.$input).attr("data-default-value");
            let items  = $rootScope[default_options.key_name].items;
            if (!items.length){
                if (default_value !== undefined){
                    search(that,"",function () {
                        that.setValue(default_value);
                    },default_value);
                }
                else{
                    search(that,"");
                }

            }
            else{
                for (let item of items){
                    item.label = item.name;
                    item.value = item.user_id;
                    that.addOption(item);
                    if (item.user_id === default_value){
                        that.setValue(item.user_id);

                    }
                }
            }

            $(that.$wrapper).on("keyup","input",function (e) {
                let keyCode = e.keyCode || e.which;
                if ($(this).val() !== ''){
                    if (e.altKey && e.ctrlKey && keyCode === 78) {
                        e.preventDefault();
                        search(that,$(this).val());
                        // Ctrl+Alt+n pressed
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
    });
};

Models.get_document_save_customers = function ($rootScope,call_back) {
    if ($rootScope.document_save_customers !== undefined){
        call_back($rootScope.document_save_customers);
    }
    else{
        $rootScope.document_save_customers = [];
        call_back([]);
    }
};
Models.get_document_save_vendors = function ($rootScope,call_back) {
    if ($rootScope.document_save_vendors !== undefined){
        call_back($rootScope.document_save_vendors);
    }
    else{
        $rootScope.document_save_vendors = [];
        call_back([]);
    }
};
Models.get_document_save_admins = function ($rootScope,call_back) {
    if ($rootScope.document_save_admins !== undefined){
        call_back($rootScope.document_save_admins);
    }
    else{
        $rootScope.document_save_admins = [];
        call_back([]);
    }
};
Models.get_document_save_workers = function ($rootScope,call_back) {
    if ($rootScope.document_save_workers !== undefined){
        call_back($rootScope.document_save_workers);
    }
    else{
        $rootScope.document_save_workers = [];
        call_back([]);
    }
};
Models.get_save_sub_domains = function ($rootScope,call_back) {
    if ($rootScope.save_sub_domains !== undefined){
        call_back($rootScope.save_sub_domains);
    }
    else{
        $rootScope.save_sub_domains = [];
        call_back([]);
    }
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

Models.get_specification_save_items = function ($rootScope,call_back) {
    if ($rootScope.specification_save_items !== undefined){
        call_back($rootScope.specification_save_items);
    }
    else{
        $rootScope.specification_save_items = [];
        call_back([]);
    }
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

Models.distribution_branch_manager = function ($http,$rootScope) {
    let before_branch = "";
    Models.custom_selectize(".distribution-branch-selectize",{
        onInitialize:function () {
            let that = this;
            let excludes = [];
            $(".service-item").each(function () {
                let this_service = $(this);
                let selectize = this_service.find("select.distribution-branch-selectize").get(0).selectize;
                let branch_id = selectize.getValue();
                if (branch_id !== ""){
                    excludes.push(branch_id);
                }

            });
            Models.get_branches($http,$rootScope,function (data) {
                let logged_branch_id = Models.logged_branch_id($rootScope);
                for (let branch of data){
                    if (branch.branch_id !== logged_branch_id){
                        let index = excludes.indexOf(branch.branch_id);
                        if (index === -1){
                            that.addOption({
                                label: branch.name,
                                value:branch.branch_id
                            });
                        }
                    }
                }
            })
        },
        onChange:function (value) {
            let that = this;
            let this_input = $(this.$input);
            if (value !== ""){
                $(".service-item select.distribution-branch-selectize").not(this_input).each(function () {
                    let selectize = $(this).get(0).selectize;
                    let branch_id = selectize.removeOption(value);

                });
            }
            else{
                if (before_branch !== ""){
                    let options = Models.get_list_from_selectize(that);
                    let filter = Models.filter_in_array(options,{value:before_branch});
                    if (filter){
                        $(".service-item select.distribution-branch-selectize").not(this_input).each(function () {
                            let selectize = $(this).get(0).selectize;
                            let branch_id = selectize.addOption(filter);

                        });
                    }
                    else{
                        Models.notify("Before branch option not found");
                    }
                }
            }

        },
        onFocus:function () {
            before_branch = this.getValue();
        }
    })
};

Models.distribution_validation = function () {
    $("#document_form").on("keyup",".distribution-quantity",function () {
        let this_input = $(this);
        let this_service = this_input.closest(".service-item");
        let item_id = this_input.attr("data-id");
        let max_amount = this_input.attr("data-max-amount");
        let unit_name = this_input.attr("data-unit-name");
        let item_name = this_input.attr("data-item-name");
        max_amount = Models.number_conversion(max_amount,"b2e");
        let this_amount = this_input.val();
        this_amount = Models.number_conversion(this_amount,"b2e");
        let total_quantity = 0;
        $(".service-item").not(this_service).each(function () {
            let service_item = $(this);
            let this_item_quantity_field = service_item.find(".distribution-quantity[data-id='"+item_id+"']");
            let this_item_quantity = this_item_quantity_field.val();
            this_item_quantity = Models.number_conversion(this_item_quantity,"b2e");
            total_quantity += this_item_quantity;
        });
        let current_total_quantity = total_quantity + this_amount;
        if (current_total_quantity > max_amount){
            let net_amount = Models.amount(max_amount - total_quantity);

            Models.notify("Not more than " + net_amount + " " + unit_name);
            net_amount = Models.number_conversion(net_amount);
            this_input.val(net_amount);
        }
    });
};
Models.special_items_form_data = function ($scope) {
    let special_items_form_data = [];
    let i = 0;
    $(".special-service-item").each(function () {
        let i_sl = i+1;
        let service_item = $(this);
        let special_item_info = service_item.data();
        let data_item_id = special_item_info['item_id'];
        if (data_item_id !== "demo_item"){
            let unit_selectize = service_item.find(".document-special-service-unit").get(0).selectize;
            let unit_name = unit_selectize.getValue();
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
                                        name:"item_id[]",
                                        value: item_id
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
                        Models.notify(j_sl+" no. item_id undefined of "+i_sl+" no. row");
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
Models.get_account_source_parents = function ($http,$rootScope,accounts_map,call_back) {
    if ($rootScope.account_source_parents !== undefined){
        call_back($rootScope.account_source_parents);
    }
    else{
        Models.request_sender($http,"get","account_source_parents",function (data) {
            if (data.find_data !== undefined){
                let account_source_parents = data.find_data;
                call_back(account_source_parents);
                $rootScope.account_source_parents = account_source_parents;
            }

        },["'"+accounts_map+"'"]);
    }
};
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
            label:"Document type",
            value:"document_type"
        },
        {
            label:"Document type option",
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

Models.negative_number = function(number){
    number = Number(number);
    return number - (number + number);
};

Models.item_unit_quantity = function(quantity,input_unit_id,item_info,output_unit_id="default",unit_name=false,bangla=false){
    let result = 0;
    let item_units = item_info.units || item_info.item_units;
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

Models.is_main_domain = function ($rootScope) {
    let result = false;
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.is_main_domain !== undefined) {
            result = $rootScope.basic_info.is_main_domain;
        }
        else{
            Models.notify("Is main domain undefined");
        }
    }
    else{
        Models.notify("Basic info undefined");
    }


    return result;
};

Models.main_domain = function ($rootScope) {
    let result = null;
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.main_domain !== undefined) {
            result = $rootScope.basic_info.main_domain;
        }
        else{
            Models.notify("Main domain undefined");
        }
    }
    else{
        Models.notify("Basic info undefined");
    }


    return result;
};
Models.site_protocol = function ($rootScope) {
    let result = null;
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.site_protocol !== undefined) {
            result = $rootScope.basic_info.site_protocol;
        }
        else{
            Models.notify("Protocol undefined");
        }
    }
    else{
        Models.notify("Basic info undefined");
    }


    return result;
};


Models.sub_domain_exist = function ($http,sub_domain,call_back) {
    let error_element = $(".domain-error");
    Models.request_sender($http,"get","sub_domain_exist",function (response) {
        let result = true;
        if (!response.status){
            result = false;
            let error_message = "Available";
            error_element.html(error_message);
        }
        else{
            let error_message = "Not available!";
            error_element.html(error_message);
        }
        call_back(result);
    },["'"+sub_domain+"'"]);
};

Models.domain_validation = function (value) {
    let result = false;
    let patt = /^[a-z0-9-_]+$/;
    let validation = patt.test(value);
    let error_element = $(".domain-error");
    let error_message = "Invalid format. example: xxxx, xxx09, xx-yy, xx_yy";
    if (value === ""){
        error_element.empty();
    }
    else{
        if (validation){
            error_element.empty();
            result = true;
        }
        else{
            error_element.html(error_message);
        }
    }
    return result;
};

Models.mailbox_init = function () {
    let mailbox = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/pages/page_mailbox.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {
                mailbox_2:true,
                expandDependency:"",
            };
            this.script_load(function () {
                Object.assign(default_options,options);
                // altair_helpers.hierarchical_slide();
                Models.init_requirement();
                altair_mailbox.init(default_options);

                $body = $('body'),
                $window = $(window),
                $pageHeading = $('#page_heading'),
                $pageAside = $('#page_aside'),
                $pageOverflow = $('#page_overflow');
                if (default_options.mailbox_2){
                    // page heading
                    altair_page._heading();
                    // page aside
                    altair_page._aside();
                    // page aside
                    altair_page._overflow();
                }

            });
        }

    };
    return mailbox;
};

Models.side_bar_list_init = function () {
    let side_bar_list = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/pages/side-bar-list.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {
                expandDependency:"",
            };
            this.script_load(function () {
                Object.assign(default_options,options);
                altair_side_bar_list.init(default_options);

            });
        }

    };
    return side_bar_list;
};


Models.cron_user = function ($http,url_param,call_back) {

    if (url_param !== undefined){
        Models.request_sender($http,"get","customer_vendor_info",function (data) {
            if (data.id !== undefined){
                Models.request_sender($http,"get","software_info_by_customer_id",function (software_info) {
                    call_back(data.user_id,software_info);
                },["'"+data.user_id+"'"]);

            }

        },["'"+url_param+"'",true]);
    }
    else{
        Models.request_sender($http,"get","software_info",function (software_info) {
            call_back(null,software_info);
        });
    }
};

Models.cart_size = function ($rootScope) {
    let window_height = $(window).height();
    let header_height = $("#header_main").outerHeight();
    let close_tools_height = $(".cart .cart-close-tools").outerHeight();
    let heading_table_height = $(".cart .heading-table").outerHeight();
    let calculation_height = $(".cart .calculation").outerHeight();
    let hr_height = $(".cart hr").outerHeight();
    let footer_height = $(".cart-footer").outerHeight();
    let total_other_height = header_height + close_tools_height + heading_table_height +
        calculation_height + hr_height + footer_height;
    let net_height = window_height - (total_other_height);
    $(".cart .pos-content .uk-overflow-container").height(net_height);
    $(".cart").css({top:header_height+"px"});

    if ($rootScope.cart.length === 1){
        $rootScope.timeout(function () {
            // reinitialize uikit margin
            altair_uikit.reinitialize_grid_margin();
        },100);

    }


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

Models.get_self_payment_bank = function($http,$rootScope,call_back){
    if ($rootScope.self_payment_bank !== undefined){
        call_back($rootScope.self_payment_bank);
    }
    else{
        Models.request_sender($http,"get","self_payment_bank_cash",function (info) {
            if (info.id !== undefined){
                call_back(info);
                $rootScope.self_payment_bank = info;
            }
            else{
                Models.notify("Self payment bank info not found");
            }
        })
    }
};
Models.payment_method_initiate = function(obj={}){
    /// payment method
    let default_options = {
        customer_payments:false,
        public_view:false,
        branch_id:null,
        products_page:false,
        self_payment:false,
        cash_on_delivery:false,
        element:".payment-method-selectize",
        selectize_options:{},
        http:null,
        rootScope:null,
        init:function () {
            let main_instance = this;
            let $http = main_instance.http;
            let $rootScope = main_instance.rootScope;
            if ($(main_instance.element).length){
                let branch_id = main_instance.branch_id;
                let customer_payments = main_instance.customer_payments;
                Models.custom_selectize(main_instance.element,{
                    onInitialize: function () {
                        let selectize = this;
                        if (main_instance.http && main_instance.rootScope){
                            Models.get_bank_cashes($http,$rootScope,function (data) {
                                for (let item of data){
                                    let new_object = new Object();
                                    Object.assign(new_object,item);
                                    if (!item.account_number){
                                        item.account_number = '';
                                    }
                                    if (item.type === "cash" || item.type === "cash_on_delivery"){
                                        new_object.account_number = "";
                                    }
                                    else{
                                        new_object.account_number = "Ac: "+item.account_number;
                                    }

                                    new_object.label = item.name;
                                    new_object.value = item.bank_id;

                                    if (item.type === "cash" && !main_instance.public_view){
                                        selectize.addOption(new_object);
                                        selectize.setValue(item.bank_id,"silent");
                                    }
                                    else if(main_instance.public_view && item.type !== "cash"){
                                        if (main_instance.cash_on_delivery){
                                            selectize.addOption(new_object);
                                        }
                                        else if(item.type !== "cash_on_delivery"){
                                            selectize.addOption(new_object);
                                        }

                                    }
                                    else {
                                        if (main_instance.cash_on_delivery){
                                            selectize.addOption(new_object);
                                        }
                                        else if(item.type !== "cash_on_delivery"){
                                            selectize.addOption(new_object);
                                        }
                                    }


                                }
                                main_instance.onBankCashSet(selectize);

                            },branch_id,customer_payments,main_instance.self_payment);
                        }
                        else{
                            main_instance.onBankCashSet(selectize);
                        }


                    },
                    onChange:function (value) {
                        let instance = this;
                        let bank_reconciliation_checkbox = $("#bank_reconciliation");
                        let mobile_bank_reconciliation_checkbox = $("#mobile_bank_reconciliation");
                        mobile_bank_reconciliation_checkbox.iCheck("uncheck");
                        bank_reconciliation_checkbox.iCheck("uncheck");
                        let reconciliation_required = false;
                        if (main_instance.customer_payments){
                            reconciliation_required = true;
                        }
                        else if (main_instance.public_view){
                            reconciliation_required = true;
                        }

                        let bank_id_selectize = this;
                        let options = Models.get_list_from_selectize(bank_id_selectize);
                        let bank_id = bank_id_selectize.getValue();
                        // get this bank info
                        let bank_info = Models.custom_filter(options,"value",bank_id);
                        if (bank_info !== undefined){
                            let type_name = bank_info.type;
                            Models.payment_details_switch(type_name,reconciliation_required);
                        }
                        else{
                            // Models.notify("Bank type undefined");
                        }
                        let other_payment_select = $("select.payment-method-selectize").not(instance.$input);
                        if (other_payment_select.length){
                            let other_payment_selectize = other_payment_select.get(0).selectize;
                            if (bank_info !== undefined){
                                other_payment_selectize.addOption(bank_info);
                            }
                            other_payment_selectize.setValue(value,"silent");
                        }

                        main_instance.onChangeDone(instance);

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
            }
        },
        onBankCashSet:function () {

        },
        onChangeDone:function () {

        }
    };
    Object.assign(default_options,obj);
    default_options.init();
    return obj;
};
Models.add_self_payment_method = function ($http,$rootScope,set_it=false) {
    $(".payment-method-selectize").each(function () {
        let payment_selector = $(this);
        Models.get_self_payment_bank($http,$rootScope,function (bank_info) {
            let payment_selectize = Models.get_selectize_instance(payment_selector);
            if(payment_selectize){
                let options = Models.get_list_from_selectize(payment_selectize);
                let filter = Models.filter_in_array(options,{type:"self"});
                if (!filter){
                    payment_selectize.addOption({
                        name:"Wallet",
                        label:"Wallet",
                        value:bank_info.bank_id,
                        type:"self",
                        account_number:"",
                    });

                    if (set_it){
                        payment_selectize.setValue(bank_info.bank_id);
                    }
                }
            }

        });

    });

};

Models.remove_self_payment_method = function () {
    $(".cart-actions").each(function () {
        let payment_selector = $(this).find(".payment-method-selectize");
        if (payment_selector.length) {
            let payment_selectize = payment_selector.get(0).selectize;
            let options = Models.get_list_from_selectize(payment_selectize);
            let filter = Models.filter_in_array(options, {type: "self"});
            if (filter) {
                payment_selectize.removeOption(filter.bank_id);
            }

        }
    });
};

Models.gallery_2 = function ($scope) {
    let gallery_2 = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/pages/page_gallery.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {

            };
            this.script_load(function () {
                Object.assign(default_options,options);
                page_gallery($scope);
            });
            return default_options;

        }

    };
    return gallery_2;
};

Models.gallery_team_2 = function ($scope) {
    let gallery_2 = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/pages/page_team.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {

            };
            this.script_load(function () {
                Object.assign(default_options,options);
                page_team($scope);
            });
            return default_options;

        }

    };
    return gallery_2;
};

Models.settings_format = function () {
    let format_data = {
        sms:{
            format: "json",
            fields:{
                rate:"input",
                handler:"switch",
                invoice:"switch",
                invoice_minimum_amount:"input",
                service:"switch",
                service_minimum_amount:"input"
            }
        },
        // share_description:{
        //     format:"input",
        //     fields:null
        // },
        recurring_service:{
            format:"switch",
            fields:null
        },service_notification:{
            format:"switch",
            fields:null
        },
        due_notification:{
            format:"switch",
            fields:null
        },
        multiple_branch:{
            format:"switch",
            fields:null
        },
        pos:{
            format:"switch",
            fields:null
        },
        invoice_bill_options:{
            format: "json",
            fields:{
                vat:"switch",
                commission:"switch",
                labor_cost:"switch",
                special_item:"switch",
                transport:"switch",
            }
        },
        required_documents:{
            format: "json",
            fields:{
                cash_sale:"switch",
                sale_return:"switch",
                cash_bill:"switch",
                bill_return:"switch",
                distribution_bill:"switch",
                transfer_bill:"switch",
                receipt:"switch",
                service:"switch",
            }
        },
        document_authorization:{
            format: "json",
            fields:{
                cash_sale:"switch",
                sale_return:"switch",
                cash_bill:"switch",
                bill_return:"switch",
                distribution_bill:"switch",
                transfer_bill:"switch",
                collection:"switch",
                payment:"switch",
                service:"switch",
            }
        },
        // pos_print_width:{
        //     format: "json",
        //     fields:{
        //         radios:{
        //             fields:["regular","custom"],
        //             active:"regular"
        //         },
        //         regular:"input",
        //         custom:"input",
        //
        //     }
        // },
    };
    return format_data;
};
Models.list_of_add_buttons = function () {
    let data = [
        {
            link:"add-item",
            name:"Add item",
            label:"items"
        },
        {
            link:"chart-of-accounts",
            name:"Add Bank cash",
            label:"bank-cashes"
        },
        {
            link:"add-drug",
            name:"Add drug",
            label:"drugs"
        },

        {
            link:"add-slider",
            name:"Add slider",
            label:"sliders"
        },

        {
            link:"add-item",
            name:"Add item",
            label:"branch-items"
        },

        {
            link:"add-product-section",
            name:"Add product section",
            label:"product-sections"
        },
        {
            link:"add-customer",
            name:"Add customer",
            label:"customers"
        },
        {
            link:"add-vendor",
            name:"Add vendor",
            label:"vendors"
        },
        {
            link:"add-company",
            name:"Add company",
            label:"companies"
        },
        {
            link:"add-transport",
            name:"Add transport",
            label:"transports"
        },
        {
            link:"add-special-item",
            name:"Add special item",
            label:"special-items"
        },
        {
            link:"add-business-category",
            name:"Add business category",
            label:"business-categories"
        },
        {
            link:"add-accounts-map",
            name:"Add accounts map",
            label:"accounts-maps"
        },
        {
            link:"add-accounts-category",
            name:"Add accounts category",
            label:"accounts-categories"
        },
        {
            link:"add-new-dynamic-page",
            name:"Add new page",
            label:"dynamic-page-manager"
        },
        {
            link:"add-new-video",
            name:"Add new video",
            label:"video-manager"
        },
        {
            link:"add-courier",
            name:"Add new courier",
            label:"couriers"
        },
        {
            link:"add-courier-pricing-rule",
            name:"Add new courier pricing rule",
            label:"courier-pricing-rules"
        },
        {
            link:"add-product-section-block",
            name:"Add product section block",
            label:"product-section-blocks"
        },

    ];
    return data;
};

Models.offline_init = function (call_back) {
    if (Models.offline_switch){
        if (Models.connection){
            Models.main_header_status(1,"Offline resource collecting...");
        }
        Models.offline_script_load(function () {
            Models.script_load("static/app/assets/js/offline.js",function () {
                Models.main_header_status(0);
                call_back();
            });
        });
    }


};
Models.offline_script_load = function (call_back) {
    Models.script_load("static/app/assets/js/plugins/JsStore-master/dist/jsstore.min.js",function () {
        Models.script_load("static/app/assets/js/plugins/JsStore-master/dist/jsstore.worker-fixed.js",function () {
            call_back();
        });

    });

};


Models.trim = function (str, chr) {
    let rgxtrim = (!chr) ? new RegExp('^\\s+|\\s+$', 'g') : new RegExp('^'+chr+'+|'+chr+'+$', 'g');
    if (str === undefined){
        return str;
    }
    return str.replace(rgxtrim, '');
};
Models.rtrim = function (str, chr) {
    let rgxtrim = (!chr) ? new RegExp('\\s+$') : new RegExp(chr+'+$');
    if (str === undefined){
        return str;
    }
    return str.replace(rgxtrim, '');
};
Models.ltrim = function (str, chr) {
    let rgxtrim = (!chr) ? new RegExp('^\\s+') : new RegExp('^'+chr+'+');
    if (str === undefined){
        return str;
    }
    return str.replace(rgxtrim, '');
};
Models.id_maker = function($rootScope,type,user_row_id,device,option,call_back){
    let result = null;

    if (offline_connection){
        let type_option = "user_id";
        // get last update information
        offline_connection.select({
            from:"last_updates",
            where:{
                type:type,
                type_option:type_option,
                device:device.toString(),
                user_row_id:user_row_id.toString()
            }
        }).then(function (result) {
            let last_update_exist = false;
            let last_amount = 0;
            if (result.length){
                last_amount = Number(result[0].value);
                last_update_exist = true;
            }
            let next_amount = last_amount + 1;
            let id_type_digit_part = Models.id_type(type,$rootScope);
            let serial_part = next_amount.toString().padStart(10,"0");
            let user_row_id_part = user_row_id.toString().padStart(10,"0");
            let device_part = device.toString().padStart(10,"0");
            let type_option_id = "";
            if (option !== ""){
                type_option_id = Models.id_type_option(option,$rootScope);

                if (!type_option_id){
                    Models.notify("Undefined option for new id");
                }
            }

            if (option.length === 66){
                option = Models.id_info(option,"self");

            }
            else if(type_option_id){
                option = type_option_id;
            }
            else if(option.length > 33){
                Models.notify("Option is too big");
            }

            let option_part = option.toString().padStart(33,"0");
            let id = id_type_digit_part + serial_part + user_row_id_part + device_part + option_part;
            result = id;
            function update_last_amount(call_back){
                if (!last_update_exist){
                    //get last id of last updates
                    offline_connection.select({
                        from:"last_updates",
                        order:{
                            by:"id",
                            type:"desc"
                        },
                        limit:1
                    }).then(function (result) {
                        let last_id_of_last_updates = 0;
                        if (result.length){
                            last_id_of_last_updates = result[0].id;
                        }
                        offline_connection.insert({
                            into:"last_updates",
                            values:[{
                                type:type,
                                type_option:type_option,
                                device:device.toString(),
                                user_row_id:user_row_id.toString(),
                                value:next_amount.toString(),
                                new_added: 1,
                                edited: 0,
                                deleted: 0,
                                id:last_id_of_last_updates + 1
                            }]
                        }).then(function (row_inserted) {
                            if (row_inserted){
                                call_back();
                            }
                        }).catch(function (error) {
                            Models.notify(error.message);
                        });

                    }).catch(function (error) {
                        Models.notify(error.message);
                    });

                }
                else{
                    offline_connection.update({
                        in:"last_updates",
                        set:{
                            value:next_amount.toString(),
                            edited: 1
                        },
                        where:{
                            type:type,
                            type_option:type_option,
                            device:device.toString(),
                            user_row_id:user_row_id.toString(),
                        }
                    }).then(function (row_updated) {
                        if (row_updated){
                            call_back();
                        }
                    }).catch(function (error) {
                        Models.notify(error.message);
                    });
                }

            }
            update_last_amount(function () {
                call_back(result);
            })

        }).catch(function (error) {
            Models.notify(error.message);
        });
    }
    else{
        Models.notify("Offline connection not stablish");
    }
    return result;

};
Models.member_id_maker = function($rootScope,type,user_row_id,device,call_back){
    let result = null;
    if (offline_connection){
        let type_option = "member_id";
        // get last update information
        offline_connection.select({
            from:"last_updates",
            where:{
                type:type,
                type_option:type_option,
                device:device.toString(),
                user_row_id:user_row_id.toString()
            }
        }).then(function (result) {
            let last_amount = 0;
            let last_update_exist = false;
            if (result.length){
                last_amount = Number(result[0].value);
                last_update_exist = true;
            }
            let next_amount = last_amount + 1;
            let prefix = Models.member_id_prefix(type,$rootScope);
            if (!prefix){
                Models.notify("Member id prefix not found");
            }

            let id = prefix + user_row_id + device + next_amount;
            result = id;
            function update_last_amount(call_back){
                if (!last_update_exist){
                    /// get last id of last updates
                    offline_connection.select({
                        from:"last_updates",
                        order:{
                            by:"id",
                            type:"desc"
                        },
                        limit:1
                    }).then(function (result) {
                        let last_id_of_last_updates = 0;
                        if (result.length) {
                            last_id_of_last_updates = result[0].id;
                        }
                        offline_connection.insert({
                            into:"last_updates",
                            values:[{
                                type:type,
                                type_option:type_option,
                                device:device.toString(),
                                user_row_id:user_row_id.toString(),
                                value:next_amount.toString(),
                                new_added: 1,
                                edited: 0,
                                deleted: 0,
                                id:last_id_of_last_updates + 1
                            }]
                        }).then(function (row_inserted) {
                            if (row_inserted){
                                call_back();
                            }
                        }).catch(function (error) {
                            Models.notify(error.message);
                        });

                    }).catch(function (error) {
                        Models.notify(error.message);
                    });

                }
                else{
                    offline_connection.update({
                        in:"last_updates",
                        set:{
                            value:next_amount.toString(),
                            edited: 1
                        },
                        where:{
                            type:type,
                            type_option:type_option,
                            device:device.toString(),
                            user_row_id:user_row_id.toString(),
                        }
                    }).then(function (row_updated) {
                        if (row_updated){
                            call_back();
                        }
                    }).catch(function (error) {
                        Models.notify(error.message);
                    });
                }

            }
            update_last_amount(function () {
                call_back(result);
            })
        }).catch(function (error) {
            Models.notify(error.message);
        });
    }
    else{
        Models.notify("Offline connection not stablish");
    }
    return result;

};
Models.document_id_maker = function($rootScope,type,type_option,user_row_id,device,call_back){
    Models.id_maker($rootScope,"document",user_row_id,device,type,function (generated_id) {
        call_back(generated_id);
    })
};
Models.document_member_id_maker = function($rootScope,type,type_option,user_row_id,device,call_back){
    Models.member_id_maker($rootScope,type_option,user_row_id,device,function (generated_id) {
        call_back(generated_id);
    })
};


Models.sales_tax_account_id = function($rootScope,vat_type,vat_amount,form_tax_account_id,call_back){
    Models.user_device_and_row_id($rootScope,function (user_info) {
        let user_row_id = user_info.logged_user_row_id;
        let device = user_info.device;
        if (form_tax_account_id){
            call_back(form_tax_account_id);
        }
        else{
            let estimate_additional_name = vat_amount;
            if (vat_type === "percent"){
                estimate_additional_name += "%";
            }

            let query = {
                from:"map_sources",
                where:{
                    additional_name:estimate_additional_name
                },
                limit:1
            };

            if (offline_connection){
                let connection = offline_connection;
                connection.select(query).then(function (result) {
                    if (result.length){
                        call_back(result[0].id);
                    }
                    else{
                        Models.id_maker($rootScope,"map_source",user_row_id,device,"",function (generated_id) {
                            connection.select({
                                from:"map_sources",
                                order:{
                                    by:"id",
                                    type:"desc"
                                }
                            }).then(function (result) {
                                let last_map_source_id = 0;
                                if (result.length) {
                                    last_map_source_id = result[0].id;
                                }
                                let time = moment().format("YYYY-MM-DD hh:mm:ss");
                                let name = vat_amount;
                                if (vat_type === "percent"){
                                    name += " %";
                                }
                                name += " tax";
                                let basic_info = $rootScope.basic_info;
                                let parent_id = basic_info.sales_taxes_category_id;
                                let accounts_category = basic_info.accounts_category;
                                let map_source_row = {
                                    id:last_map_source_id + 1,
                                    name:name,
                                    parent_id:Number(parent_id),
                                    comment:"From offline",
                                    active:1,
                                    time:time,
                                    source_icon:"",
                                    source_type:"account",
                                    negative:"",
                                    transaction_type:"",
                                    fixed:0,
                                    advance_type:"out",
                                    category_id:accounts_category,
                                    dependency:"",
                                    additional_name:estimate_additional_name.toString(),
                                    map_source_id:generated_id,
                                    new_added:1,
                                    edited:0,
                                    deleted:0,
                                };
                                connection.insert({
                                    into:"map_sources",
                                    values:[map_source_row]
                                }).then(function (inserted_rows) {
                                    if (inserted_rows){
                                        call_back(last_map_source_id + 1);
                                    }
                                    else{
                                        Models.notify("New map source row insert failed");
                                    }
                                }).catch(function (error) {
                                    Models.notify(error.message);
                                });

                            }).catch(function (error) {
                                Models.notify(error.message);
                            });
                        });
                    }
                }).catch(function (error) {
                    Models.notify(error.message);
                });
            }
            else{
                Models.notify("Offline connection not assign");
            }

        }
    });
};

Models.user_device_and_row_id = function($rootScope,call_back){
    let user = Models.logged_user($rootScope);
    if (user){
        let user_id = user.user_id;
        let user_row_id = user.id;
        if (offline_connection){
            offline_connection.select({
                from:"devices",
                where:{
                    user_id: user_id
                }
            }).then(function (result) {
                if (result.length){
                    let device = result[0];
                    let device_id = device.id;
                    call_back({
                        logged_user_id:user_id,
                        device:device_id,
                        logged_user_row_id:user_row_id
                    });
                }
            }).catch(function (error) {
                Models.notify(error.message);
            })
        }
        else{
            Models.notify("Offline connection not stable");
        }
    }
    else{
        Models.notify("logged user info not found");
    }

};
Models.MD5 = function(value){
    let MD5 = function(d){result = M(V(Y(X(d),8*d.length)));return result.toLowerCase()};function M(d){for(var _,m="0123456789ABCDEF",f="",r=0;r<d.length;r++)_=d.charCodeAt(r),f+=m.charAt(_>>>4&15)+m.charAt(15&_);return f}function X(d){for(var _=Array(d.length>>2),m=0;m<_.length;m++)_[m]=0;for(m=0;m<8*d.length;m+=8)_[m>>5]|=(255&d.charCodeAt(m/8))<<m%32;return _}function V(d){for(var _="",m=0;m<32*d.length;m+=8)_+=String.fromCharCode(d[m>>5]>>>m%32&255);return _}function Y(d,_){d[_>>5]|=128<<_%32,d[14+(_+64>>>9<<4)]=_;for(var m=1732584193,f=-271733879,r=-1732584194,i=271733878,n=0;n<d.length;n+=16){var h=m,t=f,g=r,e=i;f=md5_ii(f=md5_ii(f=md5_ii(f=md5_ii(f=md5_hh(f=md5_hh(f=md5_hh(f=md5_hh(f=md5_gg(f=md5_gg(f=md5_gg(f=md5_gg(f=md5_ff(f=md5_ff(f=md5_ff(f=md5_ff(f,r=md5_ff(r,i=md5_ff(i,m=md5_ff(m,f,r,i,d[n+0],7,-680876936),f,r,d[n+1],12,-389564586),m,f,d[n+2],17,606105819),i,m,d[n+3],22,-1044525330),r=md5_ff(r,i=md5_ff(i,m=md5_ff(m,f,r,i,d[n+4],7,-176418897),f,r,d[n+5],12,1200080426),m,f,d[n+6],17,-1473231341),i,m,d[n+7],22,-45705983),r=md5_ff(r,i=md5_ff(i,m=md5_ff(m,f,r,i,d[n+8],7,1770035416),f,r,d[n+9],12,-1958414417),m,f,d[n+10],17,-42063),i,m,d[n+11],22,-1990404162),r=md5_ff(r,i=md5_ff(i,m=md5_ff(m,f,r,i,d[n+12],7,1804603682),f,r,d[n+13],12,-40341101),m,f,d[n+14],17,-1502002290),i,m,d[n+15],22,1236535329),r=md5_gg(r,i=md5_gg(i,m=md5_gg(m,f,r,i,d[n+1],5,-165796510),f,r,d[n+6],9,-1069501632),m,f,d[n+11],14,643717713),i,m,d[n+0],20,-373897302),r=md5_gg(r,i=md5_gg(i,m=md5_gg(m,f,r,i,d[n+5],5,-701558691),f,r,d[n+10],9,38016083),m,f,d[n+15],14,-660478335),i,m,d[n+4],20,-405537848),r=md5_gg(r,i=md5_gg(i,m=md5_gg(m,f,r,i,d[n+9],5,568446438),f,r,d[n+14],9,-1019803690),m,f,d[n+3],14,-187363961),i,m,d[n+8],20,1163531501),r=md5_gg(r,i=md5_gg(i,m=md5_gg(m,f,r,i,d[n+13],5,-1444681467),f,r,d[n+2],9,-51403784),m,f,d[n+7],14,1735328473),i,m,d[n+12],20,-1926607734),r=md5_hh(r,i=md5_hh(i,m=md5_hh(m,f,r,i,d[n+5],4,-378558),f,r,d[n+8],11,-2022574463),m,f,d[n+11],16,1839030562),i,m,d[n+14],23,-35309556),r=md5_hh(r,i=md5_hh(i,m=md5_hh(m,f,r,i,d[n+1],4,-1530992060),f,r,d[n+4],11,1272893353),m,f,d[n+7],16,-155497632),i,m,d[n+10],23,-1094730640),r=md5_hh(r,i=md5_hh(i,m=md5_hh(m,f,r,i,d[n+13],4,681279174),f,r,d[n+0],11,-358537222),m,f,d[n+3],16,-722521979),i,m,d[n+6],23,76029189),r=md5_hh(r,i=md5_hh(i,m=md5_hh(m,f,r,i,d[n+9],4,-640364487),f,r,d[n+12],11,-421815835),m,f,d[n+15],16,530742520),i,m,d[n+2],23,-995338651),r=md5_ii(r,i=md5_ii(i,m=md5_ii(m,f,r,i,d[n+0],6,-198630844),f,r,d[n+7],10,1126891415),m,f,d[n+14],15,-1416354905),i,m,d[n+5],21,-57434055),r=md5_ii(r,i=md5_ii(i,m=md5_ii(m,f,r,i,d[n+12],6,1700485571),f,r,d[n+3],10,-1894986606),m,f,d[n+10],15,-1051523),i,m,d[n+1],21,-2054922799),r=md5_ii(r,i=md5_ii(i,m=md5_ii(m,f,r,i,d[n+8],6,1873313359),f,r,d[n+15],10,-30611744),m,f,d[n+6],15,-1560198380),i,m,d[n+13],21,1309151649),r=md5_ii(r,i=md5_ii(i,m=md5_ii(m,f,r,i,d[n+4],6,-145523070),f,r,d[n+11],10,-1120210379),m,f,d[n+2],15,718787259),i,m,d[n+9],21,-343485551),m=safe_add(m,h),f=safe_add(f,t),r=safe_add(r,g),i=safe_add(i,e)}return Array(m,f,r,i)}function md5_cmn(d,_,m,f,r,i){return safe_add(bit_rol(safe_add(safe_add(_,d),safe_add(f,i)),r),m)}function md5_ff(d,_,m,f,r,i,n){return md5_cmn(_&m|~_&f,d,_,r,i,n)}function md5_gg(d,_,m,f,r,i,n){return md5_cmn(_&f|m&~f,d,_,r,i,n)}function md5_hh(d,_,m,f,r,i,n){return md5_cmn(_^m^f,d,_,r,i,n)}function md5_ii(d,_,m,f,r,i,n){return md5_cmn(m^(_|~f),d,_,r,i,n)}function safe_add(d,_){var m=(65535&d)+(65535&_);return(d>>16)+(_>>16)+(m>>16)<<16|65535&m}function bit_rol(d,_){return d<<_|d>>>32-_}
    return MD5(value);
};

Models.data_sync_loading_on = (function () {
    $("a,button,.md-icon").addClass("sync-disabled");
    data_sync_from_offline_running = 1;
});
Models.data_sync_loading_off = (function () {
    $("a,button,.md-icon").removeClass("sync-disabled");
    data_sync_from_offline_running = 0;
});

Models.insert_offline_data = function (connection,object_format_data,insert_call_back) {
    let table_names = Object.keys(object_format_data);
    let fns = {};

    fns.multiple_insert = function(table_names,data,call_back){
        let table_name = table_names[0];
        let row = data[table_name];
        connection.select({
            from:table_name,
            where:{
                id:row.id
            }
        }).then(function (result) {
            if (result.length){
                connection.update({
                    in:table_name,
                    set:row,
                    where:{
                        id:row.id
                    }
                }).then(function (update_rows) {
                    table_names.shift();
                    if (table_names.length){
                        fns.multiple_insert(table_names,data,function () {
                            call_back(1);
                        });
                    }
                    else{
                        call_back(1);
                    }
                }).catch(function (error) {
                    call_back(0,error.message);
                });

            }
            else{
                connection.insert({
                    into:table_name,
                    values:[row]
                }).then(function (inserted_rows) {
                    table_names.shift();
                    if (table_names.length){
                        fns.multiple_insert(table_names,data,function () {
                            call_back(1);
                        });
                    }
                    else{
                        call_back(1);
                    }

                }).catch(function (error) {
                    call_back(0,error.message);
                });
            }
        }).catch(function (error) {
            call_back(0,error.message);
        });

    };

    fns.multiple_insert(table_names,object_format_data,function (status,error) {
        insert_call_back(status,error);
    });
};
Models.is_offline_permission = function ($rootScope) {
    let result = false;
    let offline_settings = Models.user_setting_by_key("offline",$rootScope);
    if (Number(offline_settings.active)){
        result = true;
    }
    return result;
};
Models.insert_multiple_offline_data = function (connection,collection_name,items,insert_call_back) {
    let fns = {};
    fns.offline_multiple_insert = function(items,call_back){
        let update_data = items[0];
        let prepare_data = {

        };
        prepare_data[collection_name] = update_data;

        Models.insert_offline_data(connection,prepare_data,function (status,error) {
            if (!status){
                call_back(0,error);
            }
            else{
                items.shift();
                if (items.length){
                    fns.offline_multiple_insert(items,function () {
                        call_back(1);
                    });
                }
                else{
                    call_back(1);
                }
            }

        });
    };

    fns.offline_multiple_insert(items,function (status,error) {
        if (!status){
            insert_call_back(0,error);
        }
        else{
            insert_call_back(1);
        }

    });
};

Models.insert_invoice_bill_for_offline = function (connection,data,insert_call_back) {
    let prepare_data = {
        documents: data.offline_document_info,
        invoice_bills: data.offline_invoice_bill_info,
        invoice_creators: data.offline_creator_info,
    };

    Models.insert_offline_data(connection,prepare_data,function (status,error) {
        if (!status){
            insert_call_back(0,error);
        }
        else{
            /// save invoice bill items
            let invoice_bill_items = data.offline_invoice_bill_items_info;
            Models.insert_multiple_offline_data(connection,"invoice_bill_items",invoice_bill_items,function (status,error) {
                if (!status){
                    insert_call_back(0,error);
                }
                else{
                    let payment_requests = data.offline_payment_requests_info;
                    if (payment_requests !== undefined){
                        Models.insert_multiple_offline_data(connection,"payment_requests",payment_requests,function (status,error) {
                            if (!status){
                                insert_call_back(0,error);
                            }
                            else{
                                let payments = data.offline_payments_info;
                                if (payments !== undefined){
                                    Models.insert_multiple_offline_data(connection,"payments",payments,function (status,error) {
                                        if (!status){
                                            insert_call_back(0,error);
                                        }
                                        else{
                                            insert_call_back(1);
                                        }
                                    })
                                }
                                else{
                                    insert_call_back(1);
                                }
                            }

                        })
                    }
                    else{
                        insert_call_back(1);
                    }
                }
            });
        }

    });



};
Models.insert_item_data_by_response_in_offline = function (data,$rootScope) {
    if (Models.is_offline_permission($rootScope) && Models.connection){
        // save the new data into offline database
        Models.set_offline_connection($rootScope,function (connection) {
            let prepare_data = {
                items: data.offline_item_info,
            };
            if (data.offline_category_info !== undefined){
                prepare_data.categories = data.offline_category_info;
            }
            if (data.offline_branch_item_info !== undefined){
                prepare_data.branch_items = data.offline_branch_item_info;
            }

            Models.insert_offline_data(connection,prepare_data,function (status,error) {
                if (!status){
                    Models.notify(error);
                }

            });

            // insert units data
            Models.insert_multiple_offline_data(connection,"item_units",data.offline_units_info,function (status,error) {
                if (!status){
                    Models.notify(error);
                }
            });

        });
    }
};
Models.insert_customer_data_by_response_in_offline = function (data,$rootScope) {
    if (Models.is_offline_permission($rootScope) && Models.connection){
        // save the new data into offline database
        Models.set_offline_connection($rootScope,function (connection) {
            // check limitation is available
            connection.count({
                from:"customer_vendors",
            }).then(function (total_customer) {
                let offline_settings = Models.user_setting_by_key("offline",$rootScope);
                if (offline_settings){
                    if (total_customer < Number(offline_settings.customer_limit)){
                        let prepare_data = {
                            customer_vendors: data.customer_offline_data,
                        };
                        if (data.customer_area_offline_data !== undefined){
                            prepare_data.tags = data.customer_area_offline_data;
                        }
                        Models.insert_offline_data(connection,prepare_data,function (status,error) {
                            if (!status){
                                Models.notify(error);
                            }

                        });
                    }
                    else{
                        connection.select({
                            from:"customer_vendors",
                            limit:1
                        }).then(function (result) {
                            if (result.length){
                                connection.remove({
                                    from:"customer_vendors",
                                    where:{
                                        id:result[0].id
                                    }
                                }).then(function (rows_deleted) {
                                    if (rows_deleted){
                                        let prepare_data = {
                                            customer_vendors: data.customer_offline_data,
                                        };
                                        if (data.customer_area_offline_data !== undefined){
                                            prepare_data.tags = data.customer_area_offline_data;
                                        }
                                        Models.insert_offline_data(connection,prepare_data,function (status,error) {
                                            if (!status){
                                                Models.notify(error);
                                            }

                                        });
                                    }
                                    else{
                                        Models.notify("First customer vendor not delete");
                                    }
                                }).catch(function (error) {
                                    Models.notify(error.message);
                                })
                            }
                        }).catch(function (error) {
                            Models.notify(error.message);
                        })
                    }

                }

            }).catch(function (error) {
                Models.notify(error.message);
            });

        });
    }
};
Models.insert_invoice_bill_data_by_response_in_offline = function (data,$rootScope) {
    if (Models.is_offline_permission($rootScope) && Models.connection){
        let offline_settings = Models.user_setting_by_key("offline",$rootScope);
        if (offline_settings){
            // save the new data into offline database
            Models.set_offline_connection($rootScope,function (connection) {
                let invoice_limit = offline_settings.invoice_limit;
                connection.count({
                    from: "invoice_bills"
                }).then(function (total) {
                    if (total < invoice_limit){
                        Models.insert_invoice_bill_for_offline(connection,data,function (status,error) {
                            if (!status){
                                Models.notify(error);
                            }
                        })
                    }
                    else{
                        connection.select({
                            from:"invoice_bills",
                            limit:1
                        }).then(function (result) {
                            if (result.length){
                                let document_row_id = result[0].document_row_id;
                                connection.remove({
                                    from:"invoice_bills",
                                    where:{
                                        document_row_id:document_row_id
                                    }
                                }).then(function (deleted_rows) {
                                    if (deleted_rows){
                                        connection.remove({
                                            from:"documents",
                                            where:{
                                                id:document_row_id
                                            }
                                        }).then(function (deleted_rows) {
                                            if (deleted_rows){
                                                connection.remove({
                                                    from:"invoice_bill_items",
                                                    where:{
                                                        document_row_id:document_row_id
                                                    }
                                                }).then(function (deleted_rows) {
                                                    if (deleted_rows){
                                                        connection.remove({
                                                            from:"payment_requests",
                                                            where:{
                                                                document_row_id:document_row_id
                                                            }
                                                        }).then(function (deleted_rows) {
                                                            Models.insert_invoice_bill_for_offline(connection,data,function (status,error) {
                                                                if (!status){
                                                                    Models.notify(error);
                                                                }
                                                            })
                                                        }).catch(function (error) {
                                                            Models.notify(error.message);
                                                        });
                                                    }
                                                    else{
                                                        Models.notify("First invoice bill items not delete");
                                                    }
                                                }).catch(function (error) {
                                                    Models.notify(error.message);
                                                });
                                            }
                                            else{
                                                Models.notify("First document row not delete");
                                            }
                                        }).catch(function (error) {
                                            Models.notify(error.message);
                                        });
                                    }
                                    else{
                                        Models.notify("First invoice bill row not delete");
                                    }
                                }).catch(function (error) {
                                    Models.notify(error.message);
                                })
                            }
                            else{
                                Models.notify("First document not found for delete");
                            }
                        }).catch(function (error) {

                        });
                    }
                }).catch(function (error) {
                    Models.notify(error.message);
                });



            });
        }

    }
};
Models.insert_item_unit_data_by_response_in_offline = function (data,$rootScope) {
    if (Models.is_offline_permission($rootScope) && Models.connection){
        // save the new data into offline database
        Models.set_offline_connection($rootScope,function (connection) {
            let prepare_data = {
                item_units: data.offline_unit_info,
            };
            Models.insert_offline_data(connection,prepare_data,function (status,error) {
                if (!status){
                    Models.notify(error);
                }

            });

        });
    }
};
Models.insert_branch_data_by_response_in_offline = function (data,$rootScope) {
    if (Models.is_offline_permission($rootScope) && Models.connection){
        // save the new data into offline database
        Models.set_offline_connection($rootScope,function (connection) {
            let prepare_data = {
                branches: data.offline_branch_info,
            };
            Models.insert_offline_data(connection,prepare_data,function (status,error) {
                if (!status){
                    Models.notify(error);
                }

            });

        });
    }
};

Models.document_delete_in_offline_by_response = function (document_row_id,$rootScope) {
    if (Models.is_offline_permission($rootScope) && Models.connection){
        // save the new data into offline database
        Models.set_offline_connection($rootScope,function (connection) {
            connection.select({
                from:"invoice_bills",
                where:{
                    document_row_id:document_row_id
                }
            }).then(function (result) {
                if (result.length){
                    connection.remove({
                        from:"invoice_bills",
                        where:{
                            document_row_id:document_row_id
                        }
                    }).then(function (deleted_rows) {
                        if (deleted_rows){
                            connection.remove({
                                from:"documents",
                                where:{
                                    id:document_row_id
                                }
                            }).then(function (deleted_rows) {
                                if (deleted_rows){
                                    connection.remove({
                                        from:"invoice_bill_items",
                                        where:{
                                            document_row_id:document_row_id
                                        }
                                    }).then(function (deleted_rows) {
                                        if (deleted_rows){
                                            connection.remove({
                                                from:"payment_requests",
                                                where:{
                                                    document_row_id:document_row_id
                                                }
                                            }).then(function (deleted_rows) {

                                            }).catch(function (error) {
                                                Models.notify(error.message);
                                            });
                                        }
                                        else{
                                            Models.notify("First invoice bill items not delete");
                                        }
                                    }).catch(function (error) {
                                        Models.notify(error.message);
                                    });
                                }
                                else{
                                    Models.notify("First document row not delete");
                                }
                            }).catch(function (error) {
                                Models.notify(error.message);
                            });
                        }
                        else{
                            Models.notify("First invoice bill row not delete");
                        }
                    }).catch(function (error) {
                        Models.notify(error.message);
                    })
                }
            }).catch(function (error) {
                Models.notify(error.message);
            });


        });
    }
};

Models.date_shortcut_of_report = function(call_back=function () {},options = {}){
    let default_options = {
        default_value:null,
        start_date:moment().format("YYYY-MM-DD"),
        end_date:this.start_date,
    };



    Object.assign(default_options,options);
    let start_year = Number(moment(default_options.start_date).format("YYYY"));

    let end_year = Number(moment().format("YYYY"));
    let current_date = moment().format("YYYY-MM-DD");
    let date_options = [];
    for (let i = start_year; i <= end_year; i++){
        let start_date_of_year = i+"-01-01";
        let end_date_of_year = moment(i+"-12-01").endOf('month').format("YYYY-MM-DD");
        if (Number(moment(start_date_of_year).format('x')) < Number(moment(default_options.start_date).format('x')) ){
            start_date_of_year = default_options.start_date;
        }

        if (Number(moment(end_date_of_year).format('x')) > Number(moment(default_options.end_date).format('x')) ){
            end_date_of_year = default_options.end_date;
        }


        date_options.push({
            label:i,
            value:i,
            start_date:start_date_of_year,
            end_date:end_date_of_year,
        });
    }


    let start_date_of_month = moment().startOf('month').format("YYYY-MM-DD");
    let end_date_of_month = moment().endOf('month').format("YYYY-MM-DD");

    if (Number(moment(start_date_of_month).format('x')) < Number(moment(default_options.start_date).format('x')) ){
        start_date_of_month = default_options.start_date;
    }

    if (Number(moment(end_date_of_month).format('x')) > Number(moment(default_options.end_date).format('x')) ){
        end_date_of_month = default_options.end_date;
    }

    /// this month shortcut
    date_options.push({
        label:'This month',
        value:'This month',
        start_date:start_date_of_month,
        end_date:end_date_of_month,
    });


    /// today shortcut
    date_options.push({
        label:'Last data',
        value:'Today',
        start_date:default_options.end_date ,
        end_date:default_options.end_date ,

    });

    /// custom shortcut
    date_options.push({
        label:'Custom',
        value:'Custom',
        start_date:default_options.start_date ,
        end_date:default_options.end_date ,
    });

    Models.custom_selectize(".date-shortcut-selectize",{
        options:date_options,
        onChange:function (value) {
            let start_field = $("[name='start_date']");
            let end_field = $("[name='end_date']");
            start_field.val(current_date);
            end_field.val(current_date);
            if (value !== ""){
                let filter = Models.filter_in_array(date_options,{value:value});
                if (filter){
                    start_field.val(filter.start_date);
                    end_field.val(filter.end_date);
                }
            }
        },
        onInitialize:function () {
            if (default_options.default_value){
                this.setValue(default_options.default_value);
            }
            else{
                this.setValue("Today");
            }

            call_back(this);
        }
    });
};


Models.transaction_methods = function () {

    return [
        {
            label:"Accural",
            value:"accural"
        },
        {
            label:"Cash equivalent",
            value:"cash_equivalent"
        },
        {
            label:"Cash",
            value:"cash"
        },
    ];
};
Models.transaction_method_adjustment = function($http,accounts_map_id){
    let transactions_methods = Models.transaction_methods();
    Models.custom_selectize(".transaction-method-selectize",{
        plugins: {
            'remove_button': {
                label: ''
            }
        },
        options:[
            {
                label:"Accural paid unpaid",
                value:"accural_paid_unpaid"
            },
            {
                label:"Cash equivalent",
                value:"cash_equivalent"
            },
        ],
        onChange:function (transaction_method) {
            let that = this;
            if (transaction_method !== ""){
                let target = $(that.$input).closest(".transaction-method-dropdown");
                let title_element = $(target).closest(".fancytree-title");
                let document_li = title_element.closest(".fancytree-node").closest("li");
                let account_li = document_li.closest("ul").closest("li");
                let document_node = $.ui.fancytree.getNode(document_li);
                let account_node = $.ui.fancytree.getNode(account_li);
                if (document_node && account_node){
                    let account_id = account_node.data.id;
                    let document_id = document_node.data.id;
                    let other = {
                        data:{
                            account_source:account_id,
                            document_source:document_id,
                            accounts_map:accounts_map_id,
                            transaction_method:transaction_method,
                        }
                    };
                    Models.request_sender($http,"update","map_transaction_method_adjustment",function (response) {
                        if (!response.status){
                            Models.notify("Transaction method adjustment failed");
                        }
                        else{
                            let symbols = [];
                            for (let method of transaction_method){
                                symbols.push(transactions_methods[method]);
                            }
                            title_element.find(".transaction-method-symbol").text(symbols.join(","));
                        }
                    },[],other);
                }
                else{
                    Models.notify("Undefined nodes");
                }
            }

        },
        onInitialize:function () {
            let instance = this;
            let this_input = $(this.$input);
            let before_value = this_input.attr("data-value");
            for (let i of before_value.split(",")){
                instance.addItem(i,"silent");
            }
            let transaction_method = before_value.split(",");
            let target = $(instance.$input).closest(".transaction-method-dropdown");
            let title_element = $(target).closest(".fancytree-title");
            let symbols = [];
            for (let method of transaction_method){
                symbols.push(transactions_methods[method]);
            }
            title_element.find(".transaction-method-symbol").text(symbols.join(","));

        }
    });
};
Models.selectize_height_reinitialized = function(instance){
    instance.settings.heightAdjust(instance);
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
Models.rangeSlider = function(options) {
    let option = {
        min: 1,
        max: 100,
        from: 20,
    };
    Object.assign(option,options);
    $('.ion-slider').each(function() {
        let elem = $(this);
        let min = elem.attr("data-min");
        let max = elem.attr("data-max");
        let from = elem.attr("data-from");
        Object.assign(option,{
            min:min,
            max:max,
            from:from
        });
        $(this).val('').ionRangeSlider(option);
    });
    return true;


    // $("#ionslider_date").ionRangeSlider({
    //     min: +moment().subtract(1, "years").format("X"),
    //     max: +moment().format("X"),
    //     from: +moment().subtract(6, "months").format("X"),
    //     force_edges: true,
    //     prettify: function (num) {
    //         return moment(num, "X").format("LL");
    //     }
    // });
};

Models.video_player =  function () {
    var $video_player = $('#video_player'),
        $video_playlist = $('#video_player_playlist'),
        active_class = 'md-list-item-active';
    if ($video_player.length) {

        $video_playlist.on('click', 'li' ,function(e) {
            e.stopPropagation();
            var $this = $(this);
            if(!$this.hasClass(active_class)) {
                var this_src = $this.attr('data-video-src'),
                    iframe_embed = 'https://www.youtube.com/embed/' + this_src + '?rel=0';

                $video_playlist.children('li').removeClass(active_class);
                $this.addClass(active_class);

                $video_player.velocity({
                        translateZ: 0,
                        scale: 0,
                        opacity: 0
                    },
                    {
                        duration: 280,
                        easing: easing_swiftOut,
                        complete: function() {
                            $video_player.children('iframe').attr('src',iframe_embed);
                            setTimeout(function() {
                                $video_player.velocity('reverse');
                            },280)
                        }
                    }
                );

            }
        });

        // activate first video
        $video_playlist.children('li:first').trigger('click');

    }
};
Models.peity_charts_init = function () {
    let peity_chart = {
        script_load:function (call_back) {
            Models.script_load("static/app/bower_components/peity/jquery.peity.min.js",function () {
                Models.script_load("static/app/bower_components/countUp.js/dist/countUp.min.js",function () {
                    call_back();
                });
            });
        },
        init:function (options) {
            let default_options = {
                element:"#gantt_chart",

            };
            this.script_load(function () {
                Object.assign(default_options,options);
                $(".peity_orders").peity("donut", {
                    height: 24,
                    width: 24,
                    fill: ["#8bc34a", "#eee"]
                });
                $('.countUpMe').each(function () {
                    var target = this,
                        countTo = $(target).text();
                    theAnimation = new CountUp(target, 0, countTo, 0, 2);
                    theAnimation.start();
                });
                $(".peity_visitors").peity("bar", {
                    height: 28,
                    width: 48,
                    fill: ["#d84315"],
                    padding: 0.2
                });

            });
            return default_options;

        }

    };
    return peity_chart;
};
Models.chartist_init = function () {
    let chartist = {
        script_load:function (call_back) {
            Models.css_load("static/app/bower_components/chartist/dist/chartist.min.css",function () {
                Models.css_load("static/app/bower_components/c3js-chart/c3.min.css",function () {
                    Models.script_load("static/app/bower_components/c3js-chart/c3.js",function () {
                        Models.script_load("static/app/bower_components/d3/d3.min.js",function () {
                            Models.script_load("static/app/bower_components/chartist/dist/chartist.min.js",function () {
                                call_back();
                            });
                        });
                    });
                });
            });

        },
        init:function (options,call_back = function () {}) {
            let default_options = {
                labels: ['Quarter 1', 'Quarter 2', 'Quarter 3', 'Quarter 4'],
                series: [
                    [5, 4, 3, 7],
                    [3, 2, 9, 5],
                    [1, 5, 8, 4],
                    [2, 3, 4, 6],
                    [4, 1, 2, 1]
                ]
            };
            this.script_load(function () {
                Object.assign(default_options,options);
                new Chartist.Bar('#ct-chart', default_options, {
                    // Default mobile configuration
                    stackBars: true,
                    axisX: {
                        labelInterpolationFnc: function(value) {
                            return value.split(/\s+/).map(function(word) {
                                return word[0];
                            }).join('');
                        }
                    },
                    axisY: {
                        offset: 20
                    }
                }, [
                    // Options override for media > 400px
                    ['screen and (min-width: 400px)', {
                        reverseData: true,
                        horizontalBars: true,
                        axisX: {
                            labelInterpolationFnc: Chartist.noop
                        },
                        axisY: {
                            offset: 60
                        }
                    }],
                    // Options override for media > 800px
                    ['screen and (min-width: 800px)', {
                        stackBars: false,
                        seriesBarDistance: 10
                    }],
                    // Options override for media > 1000px
                    ['screen and (min-width: 1000px)', {
                        reverseData: false,
                        horizontalBars: false,
                        seriesBarDistance: 15
                    }]
                ]);

            });
            return default_options;

        }

    };
    return chartist;
};
Models.getTwentyFourHourTime = function (amPmString) {
    let current_date = moment().format("MM/DD/YYYY");
    var d = new Date(current_date + " " + amPmString);
    return d.getHours().toString().padStart(2,'0') + ':' + d.getMinutes().toString().padStart(2,'0');
};

Models.get_time_diff = function(start_time,end_time) {

    let datetime = new Date( start_time ).getTime();
    let now = new Date(end_time).getTime();

    if( isNaN(datetime) )
    {
        return "";
    }
    let milisec_diff;

    if (datetime < now) {
        milisec_diff = now - datetime;
    }else{
        milisec_diff = datetime - now;
    }

    let days = Math.floor(milisec_diff / 1000 / 60 / (60 * 24));

    let date_diff = new Date( milisec_diff );

    return days + " Days "+ date_diff.getHours() + " Hours " + date_diff.getMinutes() + " Minutes " + date_diff.getSeconds() + " Seconds";
};

Models.copy_content_by_element_id = function(el) {
    $("#report_content .uk-button-dropdown").addClass("hidden-copy");

    var urlField = document.getElementById(el)
    var range = document.createRange()
    range.selectNode(urlField)
    window.getSelection().addRange(range)
    document.execCommand('copy');
    function clearSelection()
    {
        if (window.getSelection) {
            window.getSelection().removeAllRanges();
            $("#report_content .uk-button-dropdown").removeClass("hidden-copy");
        }
        else if (document.selection) {
            document.selection.empty();
            $("#report_content .uk-button-dropdown").removeClass("hidden-copy");
        }
    }
    clearSelection();
    Models.notify("Copied");
    $("body").click();
};

Models.multiple_image_uploader = function () {
    let multiple_image_uploader = {
        script_load:function (call_back) {
            Models.css_load("static/app/assets/js/plugins/Drag-And-Drop-File-Uploader-With-Preview-Imageuploadify/dist/imageuploadify.min.css",function () {
                Models.script_load("static/app/assets/js/plugins/Drag-And-Drop-File-Uploader-With-Preview-Imageuploadify/imageuploadify.js",function () {
                    call_back();
                });
            });

        },
        init:function (options={},call_back = function () {}) {
            let default_options = {
                element:".multiple-file-uploader"
            };
            Object.assign(default_options,options);
            this.script_load(function () {
                $(default_options.element).imageuploadify(default_options);

            });
            return default_options;

        }

    };
    return multiple_image_uploader;
};

Models.image_zoom_plugin = function () {
    let image_zoom_plugin = {
        script_load:function (call_back) {
            Models.css_load("static/app/assets/js/plugins/Feature-rich-Product-Gallery-With-Image-Zoom-xZoom/dist/xzoom.css",function () {
                Models.script_load("static/app/assets/js/plugins/Feature-rich-Product-Gallery-With-Image-Zoom-xZoom/dist/xzoom.min.js",function () {
                    call_back();
                });
            });

        },
        init:function (options={},call_back = function () {}) {
            let default_options = {
                element:".multiple-file-uploader"
            };
            Object.assign(default_options,options);
            this.script_load(function () {
                let instance = $(".xzoom, .xzoom-gallery").xzoom({tint: '#333', Xoffset: 15,hover:true});
                call_back(instance);
            });
            return default_options;

        }

    };
    return image_zoom_plugin;
};

Models.tree_script_loader = function (call_back) {
    Models.css_load("static/app/assets/skins/jquery-fancytree/ui.fancytree.min.css",function () {
        Models.script_load("static/app/bower_components/jquery.fancytree/dist/jquery.fancytree-all.min.js",function () {
            Models.script_load("static/app/assets/js/pages/plugins_tree.js",function () {
                call_back();
            });
        });
    });
    return true;
};

Models.multiple_script_loader = function(script_list,call_back){
    let fns = {
        loader:function (script_list,call_back) {
            let instance = this;
            if (script_list.length){
                let current_script = script_list[0];
                Models.script_load(current_script,function () {
                    script_list.shift();
                    instance.loader(script_list,function () {
                        call_back();
                    })
                })
            }
            else{
                call_back();
            }

        },
        init:function (script_list,call_back) {
            this.loader(script_list,function () {
                call_back();
            })

        }
    };
    fns.init(script_list,function () {
        call_back();
    });
    return fns;
};

Models.data_table_script_load = function (call_back) {
    let script_list = [
        "static/app/bower_components/datatables/media/js/jquery.dataTables.min.js",
        "static/app/bower_components/datatables-buttons/js/dataTables.buttons.js",
        "static/app/assets/js/custom/datatables/buttons.uikit.js",
        "static/app/bower_components/datatables-buttons/js/buttons.colVis.js",
        "static/app/bower_components/datatables-buttons/js/buttons.html5.js",
        "static/app/bower_components/datatables-buttons/js/buttons.print.js",
        "static/app/assets/js/custom/datatables/datatables.uikit.min.js",
        "static/app/assets/js/pages/plugins_datatables.js",
    ];
    Models.multiple_script_loader(script_list,function () {
        call_back();
    });
    return true;
};

Models.countdown_plugin = function () {
    let countdown_plugin = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/plugins/Basic-jQuery-Countdown-Clock-Plugin-revolver-js/sample/assets/js/plugin/jquery.revolver.js",function () {
                call_back();
            });

        },
        init:function (options={}) {
            let default_options = {
                element:"#countDown",
                end_time:null,
                onFinish:function () {
                    
                }
            };
            Object.assign(default_options,options);
            this.script_load(function () {
                let time_instance = moment(default_options.end_time);
                $(default_options.element).revolver({
                    year : time_instance.format("YYYY"),
                    month : time_instance.format("MM"),
                    day : time_instance.format("DD"),
                    hour : time_instance.format("HH"),
                    minute : time_instance.format("mm"),
                    second : time_instance.format("ss"),
                    daysDel : "days ",
                    onFinish:function () {
                        default_options.onFinish();
                    }
                });
            });
            return default_options;

        }

    };
    return countdown_plugin;
};
Models.rating_plugin = function () {
    let rating_plugin = {
        script_load:function (call_back) {
            Models.css_load("static/app/assets/js/plugins/Fractional-Star-Rating-jsRapStar/jsRapStar.css",function () {
                Models.script_load("static/app/assets/js/plugins/Fractional-Star-Rating-jsRapStar/jsRapStar.js",function () {
                    call_back();
                });
            });

        },
        init:function (options={},script_load=function () {}) {
            let default_options = {
                element:"#rating",
                length:5,
                colorFront: 'red'
            };
            Object.assign(default_options,options);
            this.script_load(function () {
                $(default_options.element).jsRapStar(default_options);
                script_load();
            });
            return default_options;

        }

    };
    return rating_plugin;
};

Models.image_size_by_block = function(block_number){
    let sizes = {
        "1":"long",
        "2":"rectangular",
        "3":"rectangular",
        "4":"square",
        "5":"square",
        "6":"square",
    };
    let type = sizes[block_number.toString()];
    return image_size = Models.get_upload_image_size(type);

};
Models.image_type_by_block = function(block_number){
    let result = null;
    let sizes = {
        "1":"long",
        "2":"rectangular",
        "3":"rectangular",
        "4":"square",
        "5":"square",
        "6":"square",
    };
    let type = sizes[block_number.toString()];
    if (type !== undefined){
        result = type;
    }
    return result;

};

Models.image_size_ratio = function(){
    let types = {
        over_long: {
            width: 1220,
            ratio: {
                width: 1,
                height: .2
            }
        },
        long: {
            width: 1220,
            ratio: {
                width: 1,
                height: .3
            }
        },

        semi_long: {
            width: 960,
            ratio: {
                width: 1,
                height: .4
            }
        },
        rectangular: {
            width: 960,
            ratio: {
                width: 1,
                height: .5
            }
        },
        rectangular_plus: {
            width: 960,
            ratio: {
                width: 1,
                height: .6
            }
        },
        mini_rectangular: {
            width: 300,
            ratio: {
                width: 1,
                height: .4
            }
        },



        square: {
            width: 768,
            ratio: {
                width: 1,
                height: 1
            }
        },
    };
    return types;

};
Models.get_upload_image_size = function(type){
    let result = {
        width:0,
        height:0
    };
    let size_types = Models.image_size_ratio();
    let size_type = size_types[type];
    if (size_type !== undefined){
        let width = size_type.width * size_type.ratio.width;
        let height = width * size_type.ratio.height;
        result.width = Math.round(width);
        result.height = Math.round(height);
    }

    return result;

};

Models.image_size_adjustment = function(){
    let image_size_ratio = Models.image_size_ratio();
    $(".image-by-size[data-image-type]").each(function () {
        let $this = $(this);
        let image_type = $this.attr("data-image-type");
        if (image_type !== undefined && image_type !== ""){
            let ratio_info = image_size_ratio[image_type];
            if (ratio_info !== undefined){
                let elem_width = $this.width();
                let width = elem_width * ratio_info.ratio.width;
                let height = Math.round(width * ratio_info.ratio.height);
                $this.height(height);
            }
        }
    });
    return true;
};
Models.item_selectize = function($http,$rootScope,options={}){
    let pl_obj = {
        items_load:true,
        branch_id:null,
        selectize_init:function(){},
        search_items: function (instance,value,limit = 100) {
            let that = instance;
            let other = {
                data:{}
            };
            if (this.branch_id){
                other.data.branch_id = this.branch_id;
            }
            Models.request_sender($http,"get","estimate_items",function (data) {
                // console.log(data);
                if (data.find_data !== undefined){
                    let items = data.find_data;
                    for (let item_info of items){
                        $rootScope.save_items.push(item_info);
                        item_info.label = item_info.name;
                        item_info.value = item_info.item_id;
                        that.addOption(item_info);
                    }
                    that.refreshOptions();


                }

            },["'"+value+"'",limit],other);
        },
        init:function () {
            let main_instance = this;
            Models.custom_selectize(".item-selectize",{
                searchField: ['label','alternate_name','item_code','brand_name','group_name','bangla_item_name','category_name'],
                defaultSearchField:['label','alternate_name','group_name','category_name'],
                advanceSearchOption:true,
                onInitialize:function () {
                    let that = this;
                    main_instance.selectize_init(that);
                    if (main_instance.items_load){
                        Models.get_save_items($rootScope,function (data) {
                            let items = data;
                            if (main_instance.branch_id){
                                items = Models.filter_in_array(items,{
                                    branch_id:main_instance.branch_id
                                },true);
                            }


                            for (let item_info of items){
                                item_info.label = item_info.name;
                                item_info.value = item_info.item_id;
                                that.addOption(item_info);
                            }
                            if (!items.length){

                                let other = {
                                    data:{}
                                };
                                if (main_instance.branch_id){
                                    other.data.branch_id = main_instance.branch_id;
                                }
                                Models.request_sender($http,"get","estimate_items",function (data) {
                                    // console.log(data);
                                    if (data.find_data !== undefined){
                                        let items = data.find_data;

                                        for (let item_info of items){
                                            $rootScope.save_items.push(item_info);
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.item_id;
                                            that.addOption(item_info);
                                        }

                                    }

                                },["''"],other);
                            }
                        });
                    }

                    $(that.$wrapper).on("keyup","input",function (e) {
                        let keyCode = e.keyCode || e.which;
                        if ($(this).val() !== ''){
                            if (e.altKey && e.ctrlKey && keyCode === 65) {
                                e.preventDefault();
                                main_instance.search_items(that,$(this).val(),1000);
                                // Ctrl+Alt+a pressed
                                return false;
                            }
                        }

                    });

                    $(that.$wrapper).closest("[data-uk-tooltip]").attr("title","Item name (Ctrl+Alt+A) for related search");

                },
                onType:function (value) {
                    let that = this;
                    if (!that.currentResults.total){
                        main_instance.search_items(that,value,100);
                    }

                },
                onChange:function (value) {
                    Models.selectize_height_reinitialized(this);
                },
                render: {
                    option: function(data, escape) {
                        let model_number_string = "";
                        if (data.model_number !== ""){
                            model_number_string = " - ("+escape(data.model_number)+")";
                        }
                        return  '<div class="option">' +
                            '' + escape(data.name) +
                            '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                            '</div>';
                    },
                    item: function(data, escape) {
                        let model_number_string = "";
                        if (data.model_number !== ""){
                            model_number_string = " - ("+escape(data.model_number)+")";
                        }
                        return '<div class="item">' +
                            '' + escape(data.name) +
                            '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                            '</div>';
                    }
                },
            });
        }
    };
    Object.assign(pl_obj,options);
    return pl_obj;

};

Models.report_content_copier = function(){
    $("#page_content").on("click",".copy-report-content",function () {
        Models.copy_content_by_element_id("report_content");
    });
};
Models.array_range = function(data,start, limit,$rootScope) {
    let list = [];
    let end = start + limit;
    for (let i = start; i < end; i++) {
        if (data[i] !== undefined){
            data[i]['currency'] = $rootScope.currency;
            list.push(data[i]);
        }

    }
    return list;
};


Models.current_load_scroll_id = "";
Models.load_data_by_scroll = function(rows,$rootScope,load_finish=function () {}){
    let current_load_scroll_id = Models.make_random_id(10);
    Models.current_load_scroll_id = current_load_scroll_id;


    $("tbody .data-row").remove();
    let limit = 1000;
    let skip = 0;
    let total = rows.length;
    let loaded = 0;
    let load_finish_status = 0;
    let template = $(".row-template").html();
    if (template !== undefined){
        let renderer = function () {
            let loadable_rows = Models.array_range(rows,skip,limit,$rootScope);
            loaded = loaded + loadable_rows.length;
            let output = Models.compiler(template,loadable_rows);

            let table_body = $(".uk-overflow-container table tbody");
            table_body.find(".total-row").before(output);
            skip = limit + skip;
            if (total === loaded && !load_finish_status){
                load_finish();
                load_finish_status = 1;
            }
        };
        renderer();

        Models.scroll_finish(window,function () {
            if (current_load_scroll_id === Models.current_load_scroll_id){
                if (skip <= total){
                    renderer();
                }
            }


        })

    }
    return 1;
};

Models.get_selectize_instance = function(element){
    let result = null;
    element = $(element);
    if (element.length && element.get(0) !== undefined){
        if (element.get(0).selectize !== undefined){
            result = element.get(0).selectize;
        }
    }
    return result;

};
Models.get_document_types_data = function ($http,$rootScope,call_back,business_type_id=null) {
    Models.request_sender($http,"other","document_types",function (response) {
        if (response.data !== undefined){
            call_back(response.data);
        }
        else{
            call_back([]);
        }
    },[],{
        data:{
            business_type_id
        }
    });
};
Models.get_document_types = function ($http,$rootScope,call_back,business_type_id=null,from_live=false) {
    if (from_live){
        Models.get_document_types_data($http,$rootScope,function (response) {
            call_back(response);
        },business_type_id);
    }
    else{
        if ($rootScope.document_types !== undefined){
            call_back($rootScope.document_types);
        }
        else{
            Models.get_document_types_data($http,$rootScope,function (response) {
                $rootScope.document_types = response.data;
                call_back(response);
            },business_type_id)

        }
    }

};
Models.accounts_selectize = function(options){
    let default_options = {
        element:".account-head-selectize",
        data:[],
        secondary_accounts:[],
        multiple:false,
        dropDownAnimation:true,
        onChange:function () {

        },
        addOptions:function (options,secondary_accounts,instance,accounts_selection_type) {
            let that = instance;

            let groups = [];
            let option_list = options;
            if (accounts_selection_type === 'secondary_account'){
                option_list = secondary_accounts;
            }

            for (let item_info of option_list){
                let group_name =  "";
                if (accounts_selection_type === 'accounts_head'){
                    group_name += item_info.grand_parent_name+" -> ";
                    group_name +=  item_info.parent_name;
                }
                else{
                    group_name = item_info.parent_name;
                }

                let new_option = {
                    label:item_info.name,
                    name:item_info.name,
                    value:item_info.id,
                    grand_parent_name:group_name,

                };
                that.addOption(new_option);
                groups.push(group_name);

            }



            groups = Models.unique_array(groups);
            for (let group_name of groups){
                that.addOptionGroup(group_name,{
                    value:group_name,
                    label:group_name,
                });
            }
        }
    };
    Object.assign(default_options,options);
    let plugins = {};
    if (default_options.multiple){
        plugins = {
            'remove_button': {
                label: ''
            }
        };
    }

    Models.custom_selectize(default_options.element,{
        optgroupField:"grand_parent_name",
        searchField:["label","grand_parent_name"],
        dropDownAnimation:default_options.dropDownAnimation,
        options:[

        ],
        plugins,
        onInitialize:function () {
            this.custom_options = default_options;
            let that = this;
            let default_account_id = $(that.$input).attr("data-default-value");
            let accounts_selection_type = $(that.$input).attr('data-selection-type');

            default_options.addOptions(default_options.data,default_options.secondary_accounts,that,accounts_selection_type);

            if (default_account_id !== undefined){
                for(let account_id of default_account_id.split(",")){
                    that.addItem(account_id);
                }
            }
        },
        onChange:function(value){
            Models.selectize_height_reinitialized(this);
            default_options.onChange(value,this);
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
Models.branch_finder = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:"branch_"+this.type,
        element:".branch-finder",
        type:"",
        create:false,
        set_first:false,
        multiple:false,
        initial_load:true,
        address_view:true,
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
        add_options:function (instance,options) {
            let groups = [];
            for (let item of options){
                item.label = item.name;
                item.value = item.branch_id;
                instance.addOption(item);
                groups.push(item.type);
            }
            groups = Models.unique_array(groups);
            for (let group_name of groups){
                instance.addOptionGroup(group_name,{
                    value:group_name,
                    label:Models.readable_text(group_name),
                });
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
    function search(that,keyword,call_back=function () {},default_branch_id=null){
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
        if (default_branch_id){
            other.data.branch_ids = default_branch_id;
        }

        Models.request_sender($http,"get","estimate_branches",function (response) {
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

                default_options.add_options(that,response.data);

                if (response.limit_action && keyword.length){
                    that.refreshOptions();
                }

                call_back();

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
        searchField:["label",'name','type'],
        optgroupField:"type",
        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            let that = this;
            if (default_options.initial_load){
                let default_value = $(that.$input).attr("data-default-value");
                let items  = $rootScope[default_options.key_name].items;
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
                                that.setValue(items[0].branch_id);
                            }
                            default_options.onInitialize(that);
                        });
                    }


                }
                else{
                    let branch_ids = [];
                    let default_values = (default_value || '').split(',').filter(function (item) {
                        return item.length;
                    });

                    let groups = [];

                    for (let item of items){
                        item.label = item.name;
                        item.value = item.branch_id;
                        that.addOption(item);
                        branch_ids.push(item.branch_id);
                        groups.push(item.type);
                    }

                    groups = Models.unique_array(groups);
                    for (let group_name of groups){
                        that.addOptionGroup(group_name,{
                            value:group_name,
                            label:Models.readable_text(group_name),
                        });
                    }


                    let default_item_available = branch_ids.filter(function (value) {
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
                        that.setValue(items[0].branch_id);
                    }
                    default_options.onInitialize(that);
                }
            }
            else{
                default_options.onInitialize(that);
            }
            Models.selectize_height_reinitialized(this);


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
                if (default_options.address_view){
                    template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.address) ;
                }


                template += '</span>';
                template += '</div>';
                return template;

            },
            item: function(data, escape) {
                let template = '<div class="item">';
                template += escape(data.name);
                if (default_options.address_view){
                    template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.address) ;
                }


                template += '</span>';
                template += '</div>';
                return template;
            }
        },
    });
};

Models.is_manufacture_switch_on = function($rootScope){
    return false;
};
Models.handlebars_resource = function(call_back){
    Models.multiple_script_loader([
        "static/app/bower_components/handlebars/handlebars.min.js",
        "static/app/assets/js/custom/handlebars_helpers.min.js",
    ],function () {
        call_back();
    });
};
Models.item_resource = function(call_back){
    call_back();

};
/******* if you are avoid offline feature comment out bellow two line*************/
Models.offline_switch = 0;
Models.connection = 1;

/******* if you want to offline feature comment out bellow two line*************/
//
// Models.offline_switch = 1;
// Models.connection = 0;

/******************************************************/
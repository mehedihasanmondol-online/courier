Models.offline_request_response = function(data,call_back,$scope=null){
    Models.offline_request_handler(data,function (response) {
        call_back(response);
    },$scope);
};

Models.offline_request_handler = function(form_data,call_back,$scope=null){
    let request_name = form_data.get("request_name");

    let return_object = {
        status:1,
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
            if(just_name_of_request === "basic_info"){
                Models.offline_connection.select({
                    from:"server_responses",
                    where:{
                        method_name:"basic_info"
                    }
                }).then(function (result) {

                    if (result.length){
                        call_back(result[0].response);
                    }
                    else{
                        return_object.errors.push("Basic info not found");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                    console.log(error)
                });
            }
            else if(just_name_of_request === "main_menus"){
                Models.offline_connection.select({
                    from:"server_responses",
                    where:{
                        method_name:"main_menus"
                    }
                }).then(function (result) {

                    if (result.length){
                        call_back(result[0].response);
                    }
                    else{
                        return_object.errors.push("Basic info not found");
                        call_back(return_object);
                    }

                }).catch(function (error) {
                    return_object.errors.push(error.message);
                    call_back(return_object);
                    console.log(error)
                });
            }

            else{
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

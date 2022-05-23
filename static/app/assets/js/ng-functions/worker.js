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
Models.get_chemists = function ($http,call_back,worker_id="") {
    Models.request_sender($http,"get","chemists",function (data) {
        if (data.find_data !== undefined){
            call_back(data.find_data);
        }
    },["'"+worker_id+"'"])
};
Models.worker_territories = function ($http,worker_id,call_bank) {
    Models.request_sender($http,"get","worker_territories",function (data) {
        if (data.find_data !== undefined){
            call_bank(data.find_data);
        }
    },["'"+worker_id+"'"]);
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

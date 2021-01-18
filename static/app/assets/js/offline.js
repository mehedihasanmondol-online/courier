let offline_instance = {
    init:function ($scope,$http,sync_again=false) {
        let self_instance = this;
        // get expected schema
        //initiate service worker for db indexdb
        if (Models.connection){
            if (!sync_again){
                let connection = new JsStore.Instance();
                if (!data_sync_from_offline_running){
                    self_instance.save_online_data_in_offline(connection,$http,sync_again);
                }

            }
            else{
                Models.set_offline_connection($scope.rootScope,function (connection,status) {
                    if (!data_sync_from_offline_running) {
                        if (status){
                            self_instance.save_online_data_in_offline(connection, $http,sync_again);
                        }
                        else{
                            self_instance.save_online_data_in_offline(connection, $http);
                        }

                    }
                });
            }
        }




    },
    save_online_data_in_offline:function(connection,$http,sync_again=false){
        let self_instance = this;
        Models.request_sender($http,"other","db_schema_for_offline",function (table_schema) {
            let offline_structure = {
                name:"heeshab",
                tables:table_schema
            };

            self_instance.create_db(connection,offline_structure,$http,sync_again).then(function (tables) {
                Models.main_header_status(1,"Offline storage manage...");
                if (!sync_again){
                    offline_connection = connection;
                }


                if (tables.syncable){
                    Models.main_header_status(1,"Too more syncable data exist. Offline data update after all data sync.");
                    setTimeout(function () {
                        Models.main_header_status(0);
                    },2000);
                    Models.data_sync_loading_off();
                }
                else if (tables.length){
                    Models.main_header_status(1,"Collect offline data...");
                    Models.request_sender($http,"get","offline_data",function (data) {
                        console.log(data);
                        if (data.status){
                            let offline_data = data.offline_data;
                            // console.log(offline_data);
                            let table_names = Object.keys(offline_data);

                            let fns = {};

                            fns.multiple_insert = function(table_names,data,call_back){
                                let table_name = table_names[0];
                                let rows = data[table_name];

                                connection.insert({
                                    into:table_name,
                                    values:rows
                                }).then(function () {
                                    table_names.shift();
                                    if (table_names.length){
                                        fns.multiple_insert(table_names,data,function (status,error_message) {
                                            if (status){
                                                call_back(1);
                                            }
                                            else{
                                                call_back(0,error_message);
                                            }

                                        });
                                    }
                                    else{
                                        call_back(1);
                                    }

                                }).catch(function (error) {
                                    call_back(0,error.message);
                                });
                            };

                            fns.multiple_insert(table_names,offline_data,function (status,error_message) {
                                if (status){
                                    Models.main_header_status(1,"Ready for offline");
                                    setTimeout(function () {
                                        Models.main_header_status(0);
                                    },2000);
                                    Models.data_sync_loading_off();
                                }
                                else{
                                    Models.main_header_status(1,"Something problem");
                                    console.log(error_message);
                                    setTimeout(function () {
                                        Models.main_header_status(0);
                                    },2000);
                                    Models.data_sync_loading_off();
                                }

                            });

                        }
                        else{
                            Models.data_sync_loading_off();
                        }
                    });
                }
                else{
                    Models.notify("Database created but tables not initiate");
                    setTimeout(function () {
                        Models.main_header_status(0);
                    },2000);
                    Models.data_sync_loading_off();
                }
            }).catch(function (error) {
                Models.notify(error.message);
                Models.notify("Offline database not created");
                setTimeout(function () {
                    Models.main_header_status(0);
                },2000);
                Models.data_sync_loading_off();
            });

        });
    },
    update_by_sync:function(connection,update_data,update_call_back){
        let table_names = Object.keys(update_data);
        let fns = {};
        fns.multiple_update = function(table_names,update_data,call_back){
            let table_name = table_names[0];
            Models.main_header_status(1,"Sync status changing of " + Models.readable_text(table_name));
            let table_data = update_data[table_name];
            /// new added status change
            let new_added_data = Models.filter_in_array(table_data,{
                new_added:1
            },true);
            let new_added_ids = [];
            for (let item of new_added_data){
                new_added_ids.push(item.id);
            }

            let query = {
                in:table_name,
                set:{
                    new_added: 0
                },
                where: {
                    id: {
                        in: new_added_ids
                    }
                }
            };

            connection.update(query).then(function () {
                Models.main_header_status(1,"Change has been saved of" + Models.readable_text(table_name)+" and status is new added false");

                /// edited status change
                let edited_data = Models.filter_in_array(table_data,{
                    edited:1
                },true);
                let edited_ids = [];
                for (let item of edited_data){
                    edited_ids.push(item.id);
                }

                let query = {
                    in:table_name,
                    set:{
                        edited: 0
                    },
                    where: {
                        id: {
                            in: edited_ids
                        }
                    }
                };

                connection.update(query).then(function () {
                    Models.main_header_status(1,"Change has been saved of" + Models.readable_text(table_name)+" and status is edited false");

                    /// deleted status change
                    let deleted_data = Models.filter_in_array(table_data,{
                        deleted:1
                    },true);
                    let deleted_ids = [];
                    for (let item of deleted_data){
                        deleted_ids.push(item.id);
                    }

                    let query = {
                        in:table_name,
                        set:{
                            deleted: 0
                        },
                        where: {
                            id: {
                                in: deleted_ids
                            }
                        }
                    };

                    connection.update(query).then(function () {
                        Models.main_header_status(1,"Change has been saved of" + Models.readable_text(table_name)+" and status is deleted false");

                        table_names.shift();
                        if (table_names.length){
                            fns.multiple_update(table_names,update_data,function () {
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

                }).catch(function (error) {
                    Models.notify(error.message);
                    call_back(0,error.message);
                });


            }).catch(function (error) {
                Models.notify(error.message);
                call_back(0,error.message);
            });
        };
        fns.multiple_update(table_names,update_data,function (status) {
            update_call_back(status);

        });

    },
    sync:function(connection,schema,$http,sync_call_back){
        let table_names = [];
        for(let info of schema){
            table_names.push(info.name);
        }
        let fns = {};
        fns.data = {};
        fns.multiple_select = function(table_names,schema,call_back){
            let table_name = table_names[0];

            connection.select({
                from:table_name,
                where:{
                    new_added: 1,
                    or:{
                        edited:1,
                        deleted:1
                    },
                }
            }).then(function (results) {
                fns.data[table_name] = results;
                table_names.shift();
                if (table_names.length){
                    fns.multiple_select(table_names,schema,function () {
                        call_back(1,fns.data);
                    });
                }
                else{
                    call_back(1,fns.data);
                }

            }).catch(function (error) {
                Models.notify(error.message);
                call_back(0,error.message);
            });
        };

        fns.multiple_select(table_names,schema,function (status,rows_data) {
            if (status){
                let other = {
                    data:{
                        data:JSON.stringify(rows_data)
                    }
                };
                let total_rows = 0;
                for (let table_name in rows_data){
                    total_rows += rows_data[table_name].length;
                }

                connection.select({
                    from:"basic_requirements",
                    where:{
                        type: "synced_number",
                    }
                }).then(function (results) {
                    if (total_rows){
                        if (results.length){
                            let synced_number_info = results[0];
                            other.data.synced_number = synced_number_info.value;
                            Models.request_sender($http,"post","data_sync_from_offline",function (response) {
                                if (response.status){
                                    Models.main_header_status(1,"All data has been sync of offline");
                                }
                                Models.add_action(response);
                                if (response.report !== undefined){
                                    let tables = Object.keys(response.report);
                                    if (tables.length){
                                        offline_instance.update_by_sync(connection,response.report,function (status) {
                                            if (status){
                                                sync_call_back(response.status);
                                            }
                                        });
                                    }
                                    else{
                                        sync_call_back(response.status);
                                    }

                                }
                                else{
                                    Models.notify("Sync report undefined");
                                }
                            },[],other);

                        }
                        else{
                            Models.notify("Synced number info not found");
                        }
                    }
                    else{
                        sync_call_back(1);
                    }


                }).catch(function (error) {
                    Models.notify(error.message);
                });
            }


        });
    },

    sync_delete_and_new_save:function(connection,db_structure,$http){
        Models.main_header_status(1,"Data syncing...");
        return new Promise(function (resolver,reject) {
            Models.data_sync_loading_on();
            offline_instance.sync(connection,db_structure.tables,$http,function (server_response_status) {
                Models.main_header_status(1,"Data sync done...");
                Models.main_header_status(1,"Waiting for offline...");
                if (server_response_status){
                    offline_instance.is_syncable(connection,db_structure.tables).then(function (syncable) {
                        if (!syncable){
                            connection.dropDb().then(function () {
                                connection.createDb(db_structure).then(function (tables) {
                                    resolver(tables);
                                }).catch(function (error) {
                                    Models.data_sync_loading_off();
                                    reject(error);
                                });
                            }).catch(function (error) {
                                Models.data_sync_loading_off();
                                reject(error);
                            });
                        }
                        else{
                            resolver({syncable:1});
                        }
                    });
                }
                else{
                    Models.main_header_status(1,"Sorry some process working not correctly for offline data sync");
                    setTimeout(function () {
                        Models.main_header_status(0);
                    },5000);
                    Models.data_sync_loading_off();

                }


            });
        });
    },
    is_syncable:function(connection,schema){
        let table_names = [];
        for(let info of schema){
            table_names.push(info.name);
        }
        let fns = {};
        fns.data = [];
        fns.multiple_select = function(table_names,schema,call_back){
            let table_name = table_names[0];
            connection.select({
                from:table_name,
                where:{
                    new_added: 1,
                    or:{
                        edited:1,
                        deleted:1
                    },
                }
            }).then(function (results) {
                if (results.length){
                    fns.data.push(table_name);
                }
                fns.data[table_name] = results;
                table_names.shift();
                if (table_names.length){
                    fns.multiple_select(table_names,schema,function () {
                        call_back(1,fns.data);
                    });
                }
                else{
                    call_back(1,fns.data);
                }

            }).catch(function (error) {
                Models.notify(error.message);
                call_back(0,error.message);
            });
        };

        return new Promise(function (resolver,reject) {
            fns.multiple_select(table_names,schema,function (status,tables) {
                if (status){
                    if (tables.length){
                        resolver(1);
                    }
                    else{
                        resolver(0);
                    }
                }
                else{
                    Models.notify("Something wrong in is syncable")
                }
            });
        });

    },
    create_db:function (connection,db_structure,$http,sync_again=false) {
        let db_name = db_structure.name;
        if (!sync_again){
            return connection.isDbExist(db_name).then(function(isExist) {
                if (isExist) {
                    return connection.openDb(db_name).then(function () {
                        return offline_instance.sync_delete_and_new_save(connection,db_structure,$http);
                    });

                } else {
                    return connection.createDb(db_structure);
                }
            }).catch(function(err) {
                console.error(err);
            });
        }
        else{
            return offline_instance.sync_delete_and_new_save(connection,db_structure,$http);
        }

    }
};


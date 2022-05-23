<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 12/25/2021
 * Time: 2:08 PM
 */

class CustomerConversation
{
    public $model;
    public $assistant;

    use \App\CustomerConversation\Model\CustomerConversationTrait;

    public function __construct($connection=null)
    {
        $this->model = new App\CustomerConversation\Model\CustomerConversation();
        $this->assistant = new CommonAssistant($connection);

    }

    public function customer_chat_heads($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();

        $search_keyword = $requirement['search_keyword'] ?? '';

        $multiple_result = true;

        $logged_user_id = $this->assistant->client->logged_user_id();

        $columns = $this->assistant->crud->columns_by_model(new App\CustomerConversation\Model\CustomerConversationChatHeadListView());

        $sql = "left join profiles on profiles.user_id = customer_conversation_pairs.peer 
        where customer_conversation_pairs.active != :delete and customer_conversation_pairs.owner = :owner
        ";


        $data = array(
            ":delete" => 2,
            ":owner" => $logged_user_id,

        );

        if ($search_keyword){
            $sql .= " and 
            ( 
            customer_conversation_pairs.title like :title 
            )
            ";
            $data = array_merge($data,array(
                ":title" => "%$search_keyword%",
            ));
        }


        if ($limit){
            $sql .= " group by customer_conversation_pairs.title,customer_conversation_pairs.peer order by customer_conversation_pairs.last_time desc  limit $skip,$limit ";
        }

        $debugger->data = $this->assistant->crud->retriever("customer_conversation_pairs",$columns,$sql,$data,$multiple_result);

        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['time'] = $this->assistant->time->text_date_time("d M",$item['last_time']);
            $debugger->data[$index]['new_messages'] = 0;

        }

        $new_messages = $this->check_new_messages();
        if ($new_messages->data){
            $array_instance = new ArrayAction();
            foreach ($new_messages->data as $item){
                $filter = $array_instance->filter_in_array($debugger->data,array(
                    "peer" => $item['sender'],
                    "title" => $item['title']
                ),true,false,true);

                foreach ($filter as $index => $fitem){
                    $debugger->data[$index]['new_messages'] = $item['total'];
                }
            }
        }

//        $this->assistant->print_array($debugger->data);



        $debugger->status = 1;
        return $debugger;

    }
    public function support_chat_heads($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $search_keyword = $requirement['search_keyword'] ?? '';

        $multiple_result = true;


        $columns = $this->assistant->crud->columns_by_model(new App\CustomerConversation\Model\SupportConversationChatHeadListView());

        $logged_user_id = $this->assistant->client->logged_user_id();
        $sql = "left join profiles on profiles.user_id = customers.user_id 
        
        left join customer_conversation_pairs on 
        
        customer_conversation_pairs.peer = customers.user_id 
        and 
        customer_conversation_pairs.owner = '$logged_user_id'
        
        where customers.active != :delete  ";

        $data = array(
            ":delete" => 2,
        );
        if ($search_keyword){
            $sql .= " and 
            ( 
            profiles.name like :customer_name 
            )
            ";
            $data = array_merge($data,array(
                ":customer_name" => "%$search_keyword%",
            ));
        }


        if ($limit){
            $sql .= " limit $skip,$limit ";
        }

        $debugger->data = $this->assistant->crud->retriever("customers",$columns,$sql,$data,$multiple_result);

        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['last_time'] = $item['last_time'] ? $item['last_time'] : $item['customer_time'];

        }
        array_multisort(array_column($debugger->data, 'last_time'), SORT_DESC, $debugger->data);

        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['time'] = $this->assistant->time->text_date_time("d M",$item['last_time']);
            $debugger->data[$index]['new_messages'] = 0;
        }

        $new_messages = $this->check_new_messages();
        if ($new_messages->data){
            $array_instance = new ArrayAction();
            foreach ($new_messages->data as $item){
                $filter = $array_instance->filter_in_array($debugger->data,array(
                    "peer" => $item['sender'],
                    "title" => $item['title']
                ),true,false,true);

                foreach ($filter as $index => $fitem){
                    $debugger->data[$index]['new_messages'] = $item['total'];
                }
            }
        }

        $debugger->status = 1;
        return $debugger;

    }

    public function customer_last_chat($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $last_id = $requirement['last_id'] ?? 0;
        $peer = $requirement['peer'] ?? '';
        $title = $requirement['title'] ?? '';
        $sender = $this->assistant->client->logged_user_id();

        $columns = $this->assistant->crud->columns_by_model(new App\CustomerConversation\Model\CustomerConversationChatLastView());

        $sql = "left join profiles on profiles.user_id = customer_conversation.sender 
        where customer_conversation.active != :delete and customer_conversation.id > :last_id
         and customer_conversation.title = :title and 
        (
        (customer_conversation.sender = :incoming_sender  and customer_conversation.receiver = :incoming_peer) 
        or 
        (customer_conversation.sender = :outgoing_sender  and customer_conversation.receiver = :outgoing_peer)
        ) ";

        $data = array(
            ":delete" => 2,
            ":title" => $title,
            ":last_id" => $last_id,
            ":incoming_sender" => $sender,
            ":incoming_peer" => $peer,
            ":outgoing_sender" => $peer,
            ":outgoing_peer" => $sender,

        );

        if ($limit){
            $sql .= " order by customer_conversation.time desc  limit $skip,$limit ";
        }

        $debugger->data = $this->assistant->crud->retriever("customer_conversation",$columns,$sql,$data,true);

        array_multisort(array_column($debugger->data, 'time'), SORT_ASC, $debugger->data);


        $logged_user_id = $this->assistant->client->logged_user_id();
        $conversation = array();
        $conversation_user_id = "";
        $new_conversation = array();

        foreach ($debugger->data as $index => $item){

            $own = $logged_user_id == $item['sender'] ? true : false;
            $message = array(
                "id" => $item['id'],
                "text" => $item['message'],
                "timestamp" => $item['time'],
                "file" => $item['file']
            );

            if ($conversation_user_id == $item['sender']){
                $new_conversation['messages'][] = $message;

            }
            else{
                if($new_conversation ){
                    $conversation[] = $new_conversation;
                }

                $conversation_user_id = $item['sender'];
                $new_conversation = array(
                    "own" => $own,
                    "avatar" => $item['avatar'],
                    "messages" => array(
                        $message
                    )
                );
            }

        }

        if ($new_conversation){
            $conversation[] = $new_conversation;
        }

        $debugger->data = $conversation;

        $debugger->status = 1;
        return $debugger;

    }

    public function check_new_messages(){
        $debugger = new Debugger();

        $columns = $this->assistant->crud->columns_by_model(new App\CustomerConversation\Model\CustomerConversationNewMessageView());

        $active_peer_id = $_REQUEST['current_peer_id'] ?? '';
        $active_title = $_REQUEST['current_title'] ?? '';

        $sql = "left join profiles on profiles.user_id = customer_conversation.sender 
        where customer_conversation.seen = :new and customer_conversation.receiver = :receiver
         ";

        $data = array(
            ":new" => 0,
            ":receiver" => $this->assistant->client->logged_user_id(),

        );
        if ($active_peer_id and $active_title){
            $sql .= " and customer_conversation.receiver != :active_peer_id and customer_conversation.title != :active_title ";
            $data['active_peer_id'] = $active_peer_id;
            $data['active_title'] = $active_title;
        }

        $sql .= " group by customer_conversation.sender,customer_conversation.title";

        $debugger->data = $this->assistant->crud->retriever("customer_conversation",$columns,$sql,$data,true);

        $debugger->status = 1;
        return $debugger;

    }

    public function update_pair_time(){
        $customer_conversation_pair_instance = new CustomerConversationPair($this->assistant->crud->connection);
        ///pair 1
        $customer_conversation_pair_instance->title = $this->title;
        $customer_conversation_pair_instance->owner = $this->sender;
        $customer_conversation_pair_instance->peer = $this->receiver;
        $customer_conversation_pair_instance->last_time = $this->time;
        $customer_conversation_pair_instance->update();
        //pair 2
        $customer_conversation_pair_instance->owner = $this->receiver;
        $customer_conversation_pair_instance->peer = $this->sender;
        $customer_conversation_pair_instance->update();

    }
    public function create(){
        //save message
        $this->assistant->crud->creator("customer_conversation",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function send_push_notification(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();

        $push_pull_notification_instance = new PushPullNotification($this->assistant->crud->connection);
        $subscription_object = new PushPullSubscription($this->assistant->crud->connection);
        $subscriptions = $subscription_object->get_subscriptions(array($this->receiver));
        foreach ($subscriptions as $subscription){
            $status = $push_pull_notification_instance->send_notification(array(
                "endpoint" => $subscription['endpoint'],
                "publicKey" => $subscription['publicKey'],
                "authToken" => $subscription['authToken'],
                "contentEncoding" => $subscription['contentEncoding'],
            ), array(
                "message" => $this->message,
                "title" => $this->title,
                "icon" => $setting_instance->logo
            ));

            if (!$status){
                $subscription_object->deactivate_subscription($subscription['id']);
            }
        }
    }

    public function add($image_upload=true){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            if ($image_upload){
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }
            }


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                //update pair time
                $this->update_pair_time();
                $this->send_push_notification();
                $this->create();
                $debugger_instance->add_property('id',$this->assistant->crud->last_insert_id());
                $debugger_instance->add_property('file',$this->file);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }
    public function save_images(){
        $debugger = new Debugger();
        $file_instance = new FileAction();

        //upload image
        $upload_profile_image = $file_instance->image_uploader("image","Conversation file");
        if ($upload_profile_image->status){
            $upload_data = $upload_profile_image->data;
            $this->file = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_profile_image);
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'message'                  => 'required',
            'sender'                  => 'required',
            'receiver'                  => 'required',
            'message_category'                  => 'required',
        ];

        if (isset($_FILES['image'])){
            if ($_FILES['image']['name']){
                unset($rules['message']);
            }
        }

        $validation = $validation_instance->validate($rules);

        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function form_data_collection(){


        $this->message = $_REQUEST['message'] ?? $this->message;
        $this->sender = $_REQUEST['sender'] ?? $this->sender;
        $this->receiver = $_REQUEST['receiver'] ?? $this->receiver;
        $this->title = $_REQUEST['title'] ?? $this->title;
        $this->message_category = $_REQUEST['message_category'] ?? $this->message_category;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;

        if (!$this->title){
            $this->title = "Support";
        }
        return true;
    }

    public function update_seen($id){
        return $this->assistant->crud->modifier("customer_conversation","where id = :id",array(
            "updates" => array(
                "seen" => 1
            ),
            "condition_data" => array(
                ":id" => $id
            )
        ));
    }

    public function update_total_seen_of_bulk($messages_data){
        $bulk_message_instance = new CustomerBulkMessage($this->assistant->crud->connection);
        foreach ($messages_data as $item){
            $bulk_message_instance->update_total_seen($item['title'],$item['sender']);
        }
    }

    public function update_seen_ids($ids){

        $debugger_instance = new Debugger();
        try{
            if (gettype($ids) !== 'array'){
                $ids = explode(",",$ids);
            }
            //// total seen of bulk message
            $join_ids = $this->assistant->crud->sql_in_maker($ids);
            $columns = $this->assistant->crud->columns_by_model(new App\CustomerConversation\Model\CustomerConversationSeenView());

            $get_messages = $this->assistant->crud->retriever("customer_conversation",$columns,"where id in($join_ids)",array(
                ":id"
            ),true);



            new MysqlTransaction(function ($transaction) use(&$debugger_instance,$ids,$get_messages){
                $this->assistant->crud->connection = $transaction->connection;
                foreach ($ids as $id){
                    $this->update_seen($id);
                }
                ///update total seen if bulk message
                $this->update_total_seen_of_bulk($get_messages);

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }
    public function check_message_seen($id){

        $debugger_instance = new Debugger();
        try{
            $seen_data = $this->assistant->crud->retriever("customer_conversation","seen","where id = :id",array(
                ":id" => $id
            ));
            $debugger_instance->data = $seen_data['seen'] ?? 0;
            $debugger_instance->status = 1;


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }

}
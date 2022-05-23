<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 1:26 PM
 */

class BranchItemSize
{
    public $model;
    public $assistant;

    use \App\BranchItemSize\Model\BranchItemSizeTrait;

    public $assigned = false;
    public $size_name = '';
    public $size = '';

    public function __construct($connection = null)
    {
        $this->model = new App\BranchItemSize\Model\BranchItemSize();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($item_id,$branch_id,$size_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemSize\Model\BranchItemSizeView());
        $sql = "left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_items on branch_items.branch_item_id = branch_item_sizes.branch_item_id 
       
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_sizes.branch_item_size_id and stock_update.connector_id = '' and stock_update.user_id = ''   
         
         
        where branch_item_sizes.item_id = :item_id and branch_item_sizes.branch_id = :branch_id and branch_item_sizes.item_size_id = :size_id";
        $data = array(
            ":item_id" => $item_id,
            ":size_id" => $size_id,
            ":branch_id" => $branch_id,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),

        );
        $result = $this->assistant->crud->retriever("branch_item_sizes",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        return true;

    }

    public function get_branch_item_sizes($item_id,$branch_id,$active=1){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemSize\Model\BranchItemSizeView());
        $sql = "left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_items on branch_items.branch_item_id = branch_item_sizes.branch_item_id 
       
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_sizes.branch_item_size_id and stock_update.connector_id = '' and stock_update.user_id = ''   
          
        where branch_item_sizes.item_id = :item_id  and branch_item_sizes.branch_id = :branch_id";
        $data = array(
            ":item_id" => $item_id,
            ":branch_id" => $branch_id,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),
        );

        if ($active){
            $sql .= " and branch_item_sizes.active = :active ";
            $data[':active'] = $active;
        }
        $result = $this->assistant->crud->retriever("branch_item_sizes",$columns,$sql,$data,true);

        return $result;
    }

    public function get_branch_item_size_details($branch_item_size_ids){
        $join_ids = $this->assistant->crud->sql_in_maker($branch_item_size_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemSize\Model\BranchItemSizeView());
        $sql = "left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_items on branch_items.branch_item_id = branch_item_sizes.branch_item_id 
       
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_sizes.branch_item_size_id and stock_update.connector_id = '' and stock_update.user_id = ''   
          
            
        where branch_item_sizes.branch_item_size_id in($join_ids)";
        $data = array(
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account()
        );
        $result = $this->assistant->crud->retriever("branch_item_sizes",$columns,$sql,$data,true);

        return $result;
    }
    
    public function get_multiple_branch_item_sizes($branch_item_ids,$active=0){
        if (gettype($branch_item_ids) != 'array'){
            $branch_item_ids = explode(",",$branch_item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($branch_item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemSize\Model\BranchItemSizeBranchItemView());
        $sql = "left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id  
        
        left join branch_items on branch_items.branch_item_id = branch_item_sizes.branch_item_id 
       
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_sizes.branch_item_size_id and stock_update.connector_id = '' and stock_update.user_id = ''   
            
            
        where branch_item_sizes.branch_item_id in($join_ids) and branch_item_sizes.active = :active ";
        $data = array(
            ":active" => 1,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),

        );

        if ($active){
            $sql .= " and item_sizes.active = :size_active ";
            $data[':size_active'] = $active;
        }
        if (!$branch_item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("branch_item_sizes",$columns,$sql,$data,true);
    }


    public function update_stock($branch_item_size_id,$stock){
        $this->assistant->crud->modifier("branch_item_sizes","where branch_item_size_id = :branch_item_size_id",array(
            "updates" => array(
                "stock" => $stock
            ),
            "condition_data" => array(
                ":branch_item_size_id" => $branch_item_size_id
            )
        ));
        return true;
    }
    


    public function create(){
        return $this->assistant->crud->creator("branch_item_sizes",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function deactivate_all($item_id){
        $sql = "where item_id = :item_id ";
        return $this->assistant->crud->modifier("branch_item_sizes",$sql,array(
            'updates' => array(
                "active" => 0
            ),
            "condition_data" => array(
                ":item_id" => $item_id,
            )
        ));
    }



    public function assign($item_id,$branch_id){
        $array_instance = new ArrayAction();
        $item_sizes = (new ItemSize($this->assistant->crud->connection))->get_item_sizes($item_id,0);
        $before_branch_item_sizes = $this->get_branch_item_sizes($item_id,$branch_id,0);
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $branch_item_instance->update_properties($item_id,$branch_id);
        $new_size_ids = array();


        foreach ($item_sizes as $item_size){
            if (!$array_instance->filter_in_array($before_branch_item_sizes,array(
                "item_size_id" => $item_size['id'],
                "branch_id" => $branch_id,
            ))){
                $new_size_ids[] = $item_size['id'];
            }
        }

        $id_maker_instance = new IdMaker($this->assistant->crud->connection);
        $time = $this->assistant->time->current_time_stamp();
        foreach ($new_size_ids as $id){
            $id_maker_instance->create("branch_item_size",$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device(),$branch_item_instance->branch_item_id);
            $this->branch_item_size_id = $id_maker_instance->generated_id;
            $this->item_size_id = $id;
            $this->item_id = $item_id;
            $this->stock = 0;
            $this->active = 1;
            $this->time = $time;
            $this->branch_id = $branch_id;
            $this->branch_item_id = $branch_item_instance->branch_item_id;
            $this->create();
        }

        return true;
    }


}
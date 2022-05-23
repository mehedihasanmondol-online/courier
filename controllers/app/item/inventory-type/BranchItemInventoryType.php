<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 1:26 PM
 */

class BranchItemInventoryType
{
    public $model;
    public $assistant;

    use \App\BranchItemInventoryType\Model\BranchItemInventoryTypeTrait;

    public $assigned = false;
    public $inventory_type_name = '';
    public $inventory_type = '';


    public function __construct($connection = null)
    {
        $this->model = new App\BranchItemInventoryType\Model\BranchItemInventoryType();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($item_id,$branch_id,$inventory_type_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemInventoryType\Model\BranchItemInventoryTypeView());
        $sql = "left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        left join branch_items on branch_items.branch_item_id = branch_item_inventory_types.branch_item_id 
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_inventory_types.branch_item_inventory_type_id and stock_update.connector_id = '' and stock_update.user_id = ''   
        
        where branch_item_inventory_types.item_id = :item_id and branch_item_inventory_types.branch_id = :branch_id and branch_item_inventory_types.item_inventory_type_id = :inventory_type_id";
        $data = array(
            ":item_id" => $item_id,
            ":inventory_type_id" => $inventory_type_id,
            ":branch_id" => $branch_id,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),
        );
        $result = $this->assistant->crud->retriever("branch_item_inventory_types",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        return true;

    }

    public function get_branch_item_inventory_types($item_id,$branch_id,$active=1){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemInventoryType\Model\BranchItemInventoryTypeView());
        $sql = "left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        left join branch_items on branch_items.branch_item_id = branch_item_inventory_types.branch_item_id 
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_inventory_types.branch_item_inventory_type_id and stock_update.connector_id = '' and stock_update.user_id = ''   
        
        where branch_item_inventory_types.item_id = :item_id  and branch_item_inventory_types.branch_id = :branch_id";
        $data = array(
            ":item_id" => $item_id,
            ":branch_id" => $branch_id,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account()

        );
        if ($active){
            $sql .= " and branch_item_inventory_types.active = :active ";
            $data[':active'] = $active;
        }
        $result = $this->assistant->crud->retriever("branch_item_inventory_types",$columns,$sql,$data,true);

        return $result;
    }

    public function get_branch_item_inventory_type_details($branch_item_inventory_type_ids){
        $join_ids = $this->assistant->crud->sql_in_maker($branch_item_inventory_type_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemInventoryType\Model\BranchItemInventoryTypeView());
        $sql = "left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        left join branch_items on branch_items.branch_item_id = branch_item_inventory_types.branch_item_id 
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_inventory_types.branch_item_inventory_type_id and stock_update.connector_id = '' and stock_update.user_id = ''   
        
        where branch_item_inventory_types.branch_item_inventory_type_id in($join_ids)";
        $data = array(
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account()
        );
        $result = $this->assistant->crud->retriever("branch_item_inventory_types",$columns,$sql,$data,true);

        return $result;
    }
    
    public function get_multiple_branch_item_inventory_types($branch_item_ids,$active=0){
        if (gettype($branch_item_ids) != 'array'){
            $branch_item_ids = explode(",",$branch_item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($branch_item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItemInventoryType\Model\BranchItemInventoryTypeBranchItemView());
        $sql = "left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id  
        
        left join branch_items on branch_items.branch_item_id = branch_item_inventory_types.branch_item_id 
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = branch_item_inventory_types.branch_item_inventory_type_id and stock_update.connector_id = '' and stock_update.user_id = ''   
        
            
        where branch_item_inventory_types.branch_item_id in($join_ids) and branch_item_inventory_types.active = :active ";
        $data = array(
            ":active" => 1,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),

        );

        if ($active){
            $sql .= " and item_inventory_types.active = :type_active ";
            $data[':type_active'] = $active;
        }

        if (!$branch_item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("branch_item_inventory_types",$columns,$sql,$data,true);
    }


    public function update_stock($branch_item_inventory_type_id,$stock){
        $this->assistant->crud->modifier("branch_item_inventory_types","where branch_item_inventory_type_id = :branch_item_inventory_type_id",array(
            "updates" => array(
                "stock" => $stock
            ),
            "condition_data" => array(
                ":branch_item_inventory_type_id" => $branch_item_inventory_type_id
            )
        ));
        return true;
    }
    


    public function create(){
        return $this->assistant->crud->creator("branch_item_inventory_types",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function deactivate_all($item_id){
        $sql = "where item_id = :item_id ";
        return $this->assistant->crud->modifier("branch_item_inventory_types",$sql,array(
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
        $item_inventory_types = (new ItemInventoryType($this->assistant->crud->connection))->get_item_inventory_types($item_id,0);
        $before_branch_item_inventory_types = $this->get_branch_item_inventory_types($item_id,$branch_id,0);
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $branch_item_instance->update_properties($item_id,$branch_id);
        $new_inventory_type_ids = array();


        foreach ($item_inventory_types as $item_inventory_type){
            if (!$array_instance->filter_in_array($before_branch_item_inventory_types,array(
                "item_inventory_type_id" => $item_inventory_type['id'],
                "branch_id" => $branch_id,
            ))){
                $new_inventory_type_ids[] = $item_inventory_type['id'];
            }
        }

        $id_maker_instance = new IdMaker($this->assistant->crud->connection);
        $time = $this->assistant->time->current_time_stamp();
        foreach ($new_inventory_type_ids as $id){
            $id_maker_instance->create("branch_item_inventory_type",$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device(),$branch_item_instance->branch_item_id);
            $this->branch_item_inventory_type_id = $id_maker_instance->generated_id;
            $this->item_inventory_type_id = $id;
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
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 1:26 PM
 */

class CombinedAdditionalStock
{
    public $model;
    public $assistant;

    use \App\CombinedAdditionalStock\Model\CombinedAdditionalStockTrait;

    public $assigned = false;

    public function __construct($connection = null)
    {
        $this->model = new App\CombinedAdditionalStock\Model\CombinedAdditionalStock();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($item_id,$branch_id,$size_id,$inventory_type_id){
        $columns = $this->assistant->crud->columns_by_model(new App\CombinedAdditionalStock\Model\CombinedAdditionalStockView());
        $sql = "
        left join branch_items on branch_items.branch_item_id = combined_additional_stocks.branch_item_id 
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = combined_additional_stocks.combined_stock_id and stock_update.connector_id = '' and stock_update.user_id = ''   
        
        where combined_additional_stocks.item_id = :item_id and combined_additional_stocks.branch_id = :branch_id and combined_additional_stocks.size_id = :size_id and combined_additional_stocks.inventory_type_id = :inventory_type_id";
        $data = array(
            ":item_id" => $item_id,
            ":branch_id" => $branch_id,
            ":inventory_type_id" => $inventory_type_id,
            ":size_id" => $size_id,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),

        );
        $result = $this->assistant->crud->retriever("combined_additional_stocks",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = true;
        }
        else{
            $this->item_id = $item_id;
            $this->branch_id = $branch_id;
            $this->size_id = $size_id;
            $this->inventory_type_id = $inventory_type_id;
            $this->assigned = false;
        }
        return true;

    }

    public function get_combined_additional_stocks($branch_item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\CombinedAdditionalStock\Model\CombinedAdditionalStockView());
        $sql = "
        left join branch_items on branch_items.branch_item_id = combined_additional_stocks.branch_item_id 
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = combined_additional_stocks.combined_stock_id and stock_update.connector_id = '' and stock_update.user_id = ''   
            
        where combined_additional_stocks.branch_item_id = :branch_item_id and combined_additional_stocks.active = :active";
        $data = array(
            ":active" => 1,
            ":branch_item_id" => $branch_item_id,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),
        );
        $result = $this->assistant->crud->retriever("combined_additional_stocks",$columns,$sql,$data,true);

        return $result;
    }

    public function get_multiple_combined_additional_stocks($branch_item_ids){
        if (gettype($branch_item_ids) != 'array'){
            $branch_item_ids = explode(",",$branch_item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($branch_item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\CombinedAdditionalStock\Model\CombinedAdditionalStockView());
        $sql = "left join branch_items on branch_items.branch_item_id = combined_additional_stocks.branch_item_id 
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = combined_additional_stocks.combined_stock_id and stock_update.connector_id = '' and stock_update.user_id = ''   
            
            
        where combined_additional_stocks.branch_item_id in($join_ids) and combined_additional_stocks.active = :active ";
        $data = array(
            ":active" => 1,
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),

        );
        if (!$branch_item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("combined_additional_stocks",$columns,$sql,$data,true);
    }


    public function update_stock($combined_stock_id,$stock){
        return $this->assistant->crud->modifier("combined_additional_stocks","where combined_stock_id = :combined_stock_id",array(
            "updates" => array(
                "stock" => $stock
            ),
            "condition_data" => array(
                ":combined_stock_id" => $combined_stock_id
            )
        ));
    }

    public function update_stock_value($combined_stock_id,$stock_value){
        return $this->assistant->crud->modifier("combined_additional_stocks","where combined_stock_id = :combined_stock_id",array(
            "updates" => array(
                "stock_value" => $stock_value
            ),
            "condition_data" => array(
                ":combined_stock_id" => $combined_stock_id
            )
        ));
    }




    public function create(){
        return $this->assistant->crud->creator("combined_additional_stocks",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function assign(){
        $result = false;
        if (!$this->assigned){
            $this->active = 1;
            $id_maker_instance = new IdMaker($this->assistant->crud->connection);
            /// make combined_additional_stock id
            $id_maker_instance->create('combined_additional_stock',$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device());
            $this->combined_stock_id = $id_maker_instance->generated_id;
            $result = $this->create();
        }
        return $result;
    }


}
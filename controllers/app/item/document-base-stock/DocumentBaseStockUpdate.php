<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/25/2021
 * Time: 4:22 PM
 */

class DocumentBaseStockUpdate
{
    public $model;
    public $assistant;

    use \App\DocumentBaseStock\Model\DocumentBaseStockTrait;

    public $stocks = array();
    public $branch_item_ids = array();
    public $sync_data = array();
    public $update_items = array();

    public $item_per_line = 5;
    public $branch_id = "";
    public $loop = 0;
    public $max_loop = 20;
    public $total_adjusted = 0;
    public $table_name = "document_base_stocks";
    public $adjustable_items = array();

    public function __construct($connection = null,$branch_id,$table_name="")
    {
        $this->model = new App\DocumentBaseStock\Model\DocumentBaseStock();
        $this->assistant = new CommonAssistant($connection);
        $this->branch_id = $branch_id;
        if ($table_name){
            $this->table_name = $table_name;
        }

    }

    public function add_item_requirement($branch_item_id,$amount,$document_element_id,$additional_service_ids,$description,$additional_stock_id,$connector_ids){
        $this->sync_data[] = array(
            "offset" => 0,
            "limit" => $this->item_per_line,
            "status" => 0, /// 1 meaning stock data matched,
            "branch_item_id" => $branch_item_id,
            "additional_stock_id" => $additional_stock_id,
            "expected_amount" => $amount,
            "purchase_price" => $amount,
            "document_element_id" => $document_element_id,
            "description" => $description,
            "additional_service_ids" => $additional_service_ids,
            "connector_ids" => $connector_ids,
            "adjustment_items" => array(),
        );
    }

    public function sync_stocks(){
        $array_instance = new ArrayAction();

        $columns = $this->assistant->crud->columns_by_model(new App\DocumentBaseStock\Model\DocumentBaseStockView());
        $additional_sql_array = array();

        $this->branch_item_ids = array();
        foreach ($array_instance->query_in_array($this->sync_data,array("expected_amount" => 0),true,">") as $item){
            $offset = $item['offset'];
            $limit = $item['limit'];
            $branch_item_id = $item['branch_item_id'];
            $additional_stock_id = $item['additional_stock_id'];
            $additional_sql_array[] = " id in( select id from (
            select id from $this->table_name where branch_item_id = '$branch_item_id' and additional_stock_id = '$additional_stock_id' and stock > '0' and branch_id = '$this->branch_id' limit $offset,$limit 
             ) as ids )";

            $this->branch_item_ids[] = $item['branch_item_id'];

        }

        $additional_sql = join(" or ",$additional_sql_array);


        if ($this->branch_item_ids){
            $sql = " where $additional_sql ";
            $data = array(
                ":empty" => 0,
            );

            $this->stocks = $this->assistant->crud->retriever($this->table_name,$columns,$sql,$data,true);
        }

        return true;

    }

    public function update(){
        foreach ($this->sync_data as $data){
            foreach ($data['adjustment_items'] as $item){
                $this->assistant->crud->modifier($this->table_name,"stock = stock - :amount where id = :id",$item);
            }
        }
    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 1:26 PM
 */

class BranchItem
{
    public $model;
    public $assistant;

    use \App\BranchItem\Model\BranchItemTrait;

    public $assigned = false;
    public $increment_string = '';

    public $document_id = '';

    public $quantity = 0;
    public $flat_quantity = 0;
    public $flat_rate = 0;
    public $unit_id = 0;
    public $default_unit_id = 0;
    public $rate = 0;
    public $purchase_price = 0;
    public $item_name = "";
    public $item_size_name = "";
    public $branch_item_size_id = 0;
    public $combined_stock_id = 0;
    public $size_id = 0;
    
    public $item_inventory_type_name = "";
    public $branch_item_inventory_type_id = 0;
    public $inventory_type_id = 0;
    

    public $document_type_id = 6;
    public $document_type_option_id = 17;
    public $settings;
    public $manufacture = 0;

    public function __construct($connection = null)
    {
        $this->model = new App\BranchItem\Model\BranchItem();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();
        $this->settings->update_required_document_property();
        $this->settings->set_manufacture_item_additional_field();
        $this->manufacture = $this->settings->is_manufacture_switch_on();

    }

    public function update_properties($item_id,$branch_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemRateView());
        $sql = "left join items on items.item_id = branch_items.item_id 
        where branch_items.item_id = :item_id and branch_items.branch_id = :branch_id ";
        $data = array(
            ":item_id" => $item_id,
            ":branch_id" => $branch_id
        );
        $result = $this->assistant->crud->retriever("branch_items",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }
        else{

            $this->assigned = 0;
            $this->item_id = $item_id;
            $this->branch_id = $branch_id;
            $this->stock = 0;
            $this->average_rate = 0;
            $this->active = 1;
            $this->time = $this->assistant->time->current_time_stamp();
        }
        return true;

    }

    public function update_properties_by_branch_item_id($branch_item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemMigrationView());
        $sql = "left join items on items.item_id = branch_items.item_id 
        where branch_items.branch_item_id = :branch_item_id ";
        $data = array(
            ":branch_item_id" => $branch_item_id,
        );
        $result = $this->assistant->crud->retriever("branch_items",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }
        else{

            $this->assigned = 0;

        }
        return true;

    }


    public function get_branch_item(){
        $this->stock = $this->assistant->number->amount($this->stock,2);
        $this->purchase_price = $this->assistant->number->amount($this->purchase_price,2);
        return $this->assistant->crud->object_vars_by_model(new App\BranchItem\Model\BranchItemPropertyView(),$this);
    }
    public function update_stock($branch_item_id,$stock){
        $this->assistant->crud->modifier("branch_items","where branch_item_id = :branch_item_id",array(
            "updates" => array(
                "stock" => $stock
            ),
            "condition_data" => array(
                ":branch_item_id" => $branch_item_id
            )
        ));
        return true;
    }

    public function update_stock_value($branch_item_id,$stock_value){
        $this->assistant->crud->modifier("branch_items","where branch_item_id = :branch_item_id",array(
            "updates" => array(
                "stock_value" => $stock_value
            ),
            "condition_data" => array(
                ":branch_item_id" => $branch_item_id
            )
        ));
        return true;
    }

    


    public function get_branch_items($item_id,$branch_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItem());
        $sql = "
        where branch_items.branch_id = :branch_id and branch_items.item_id = :item_id ";
        $data = array(
            ":branch_id" => $branch_id,
            ":item_id" => $item_id
        );

        return $this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true);

    }

    public function branch_items_of_branch($item_ids,$branch_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemStockView());
        $join_item_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $sql = "left join items on items.item_id = branch_items.item_id 
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        where branch_items.branch_id = :branch_id and branch_items.item_id in($join_item_ids) ";
        $data = array(
            ":branch_id" => $branch_id,
        );

        return $this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true);

    }



    public function get_export_branch_items($branch_id){

        if ($this->settings->item_additional_fields['size'] and $this->manufacture) {
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemSizeAndInventoryTypeExportView());

        }
        elseif ($this->settings->item_additional_fields['size']) {
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemSizeExportView());
        }

        elseif ($this->manufacture) {
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemInventoryTypeExportView());
        }

        else{
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemExportView());
        }

        $sql = "left join items on items.item_id = branch_items.item_id 
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_id = branch_items.branch_item_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_id = branch_items.branch_item_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        
        where branch_items.branch_id = :branch_id and branch_items.active = :assign and items.active = :active ";

        if ($this->manufacture and $this->settings->item_additional_fields['size']){
            $sql .= " and item_inventory_types.active = '1' and item_sizes.active = '1' 
             group by branch_item_inventory_types.branch_item_inventory_type_id,branch_item_sizes.branch_item_size_id ";
        }
        elseif ($this->manufacture){
            $sql .= " and item_inventory_types.active = '1' 
             group by branch_item_inventory_types.branch_item_inventory_type_id ";
        }

        elseif ($this->settings->item_additional_fields['size']){
            $sql .= " and item_sizes.active = '1' 
             group by branch_item_sizes.branch_item_size_id ";
        }

        $sql .= " order by items.name asc ";


        $data = array(
            ":branch_id" => $branch_id,
            ":assign" => 1,
            ":active" => 1,
        );
        return $this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true);

    }

    public function get_stock_flow_branch_items($branch_item_ids){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemStockFlowView());
        $join_branch_items = $this->assistant->crud->sql_in_maker($branch_item_ids);
        $sql = "left join items on items.item_id = branch_items.item_id 
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        where branch_items.branch_item_id in($join_branch_items) ";
        $data = array(
        );
        return $this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true);

    }
    public function get_stock_flow_branch_items_by_item_id($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemStockFlowView());
        $sql = "left join items on items.item_id = branch_items.item_id 
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        where branch_items.item_id = :item_id ";
        $data = array(
            ":item_id" => $item_id
        );
        return $this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true);

    }


    public function get_size_stock_flow_branch_items($branch_item_ids){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemSizeStockFlowView());
        $join_branch_items = $this->assistant->crud->sql_in_maker($branch_item_ids);
        $sql = "left join items on items.item_id = branch_items.item_id 
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_id = branch_items.branch_item_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        where branch_item_sizes.branch_item_size_id in($join_branch_items) ";
        $data = array(
        );
        return $this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true);

    }


    public function get_branch_item_ids($item_id,$branch_ids=array()){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemIdsView());

        $sql = "
        where  branch_items.item_id = :item_id ";
        $data = array(
            ":item_id" => $item_id
        );

        if ($branch_ids){
            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
            $sql .= " and branch_items.branch_id in($join_branch_ids) ";

        }
        $branch_item_ids = array();

        foreach ($this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true) as $item){
            $branch_item_ids[] = $item['branch_item_id'];
        }
        return $branch_item_ids;

    }

    public function get_branch_item_size_ids($item_id,$branch_ids=array()){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemIdsView());

        $sql = "
        where  branch_item_sizes.item_id = :item_id ";
        $data = array(
            ":item_id" => $item_id
        );

        if ($branch_ids){
            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
            $sql .= " and branch_item_sizes.branch_id in($join_branch_ids) ";

        }

        $branch_item_ids = array();

        foreach ($this->assistant->crud->retriever("branch_item_sizes",$columns,$sql,$data,true) as $item){
            $branch_item_ids[] = $item['branch_item_size_id'];
        }
        return $branch_item_ids;

    }


    public function get_stocks($branch_item_ids,$sale_stock=false){
        $array_instance = new ArrayAction();
        $setting_instance = $this->settings;

        $join_ids = $this->assistant->crud->sql_in_maker($branch_item_ids);
        if ($sale_stock){
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemStockSaleView());
        }
        else{
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemStockView());
        }

        $sql = "left join items on items.item_id = branch_items.item_id 
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        
        left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
        stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
        stock_update.additional_service_id = '' and stock_update.connector_id = '' and stock_update.user_id = ''   
        
        where branch_items.branch_item_id in($join_ids) ";

        $data = $this->assistant->crud->retriever("branch_items",$columns,$sql,array(
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account()
        ),true);

        $branch_item_ids = array();
        foreach ($data as $item){
            $branch_item_ids[] = $item['branch_item_id'];
        }

        $items_sizes = array();
        if ($setting_instance->item_additional_fields['size']) {
            $size_instance = new BranchItemSize($this->assistant->crud->connection);
            $items_sizes = $size_instance->get_multiple_branch_item_sizes($branch_item_ids);
        }

        $items_inventory_types = array();
        if ($this->manufacture) {
            $inventory_type_instance = new BranchItemInventoryType($this->assistant->crud->connection);
            $items_inventory_types = $inventory_type_instance->get_multiple_branch_item_inventory_types($branch_item_ids);
        }

        $items_combined_stocks = array();
        if ($this->manufacture and $setting_instance->item_additional_fields['size']) {
            $combined_stock_instance = new CombinedAdditionalStock($this->assistant->crud->connection);
            $items_combined_stocks = $combined_stock_instance->get_multiple_combined_additional_stocks($branch_item_ids);
        }
        
        
        foreach ($branch_item_ids as $index => $branch_item_id){
            $data[$index]['sizes'] = $array_instance->query_in_array($items_sizes,array(
                "branch_item_id" => $branch_item_id
            ),true);
            $data[$index]['inventory_types'] = $array_instance->query_in_array($items_inventory_types,array(
                "branch_item_id" => $branch_item_id
            ),true);

            $data[$index]['combines_stocks'] = $array_instance->query_in_array($items_combined_stocks,array(
                "branch_item_id" => $branch_item_id
            ),true);


        }
        



        return $data;

    }

    public function estimate_branch_items($requirement=array(),$limit=0,$skip=0,$pos=false){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $inventory_type_recommended_tags = (new ItemInventoryType())->recommended_tags;

        $search_keyword = $requirement['search_keyword'] ?? '';
        $search_keyword = trim($search_keyword);
        $branch_item_ids = $requirement['branch_item_ids'] ?? '';
        $stock_required = $requirement['stock_required'] ?? 0;
        $inventory_type = $requirement['inventory_type'] ?? 0;
        if (gettype($branch_item_ids) != 'array'){
            $branch_item_ids = explode(",",$branch_item_ids);
        }
        $branch_item_ids = $array_instance->remove_empty_elements($branch_item_ids);

        $join_sql = "";
        $size_join_sql = "
        left join branch_item_sizes on branch_item_sizes.branch_item_id = branch_items.branch_item_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        ";

        $inventory_type_join_sql = "
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_id = branch_items.branch_item_id 
       
        left join item_inventory_types on item_inventory_types.item_id = items.item_id and item_inventory_types.active = '1'
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
       
        ";

        $combined_stock_join_sql = "
        left join combined_additional_stocks on 
        combined_additional_stocks.branch_item_id = branch_items.branch_item_id and 
        combined_additional_stocks.size_id = branch_item_sizes.item_size_id and 
        combined_additional_stocks.inventory_type_id = branch_item_inventory_types.item_inventory_type_id 
        ";

        if ($this->settings->item_additional_fields['size']){
            $join_sql .= $size_join_sql;
        }

        if ($this->manufacture){
            $join_sql .= $inventory_type_join_sql;
        }

        if ($this->settings->item_additional_fields['size'] and $this->manufacture){
            $join_sql .= $combined_stock_join_sql;
        }


        if ($this->settings->item_additional_fields['size'] and $this->manufacture){
            $join_sql .= "
             
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = combined_additional_stocks.combined_stock_id and stock_update.connector_id = '' and stock_update.user_id = ''   
       
            ";
        }

        elseif ($this->settings->item_additional_fields['size']){
            $join_sql .= "
            
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = branch_item_sizes.branch_item_size_id and stock_update.connector_id = '' and stock_update.user_id = ''   
        
            ";

        }
        elseif ($this->manufacture){
            $join_sql .= "
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = branch_item_inventory_types.branch_item_inventory_type_id and stock_update.connector_id = '' and stock_update.user_id = ''   
       
            ";
        }
        else if (!$this->settings->item_additional_fields['size'] and !$this->manufacture){
            $join_sql .= "
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = '' and stock_update.connector_id = '' and stock_update.user_id = ''   
            
      
            ";
        }



        $sql = " left join items on items.item_id = branch_items.item_id  
        
        
        
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id  
        left join tags as group_tag on group_tag.id = items.group_id 
        left join tags as category_tag on category_tag.id = items.group_id 
        left join item_part_numbers on item_part_numbers.item_id = items.item_id 
        left join tags as part_number_tag on part_number_tag.id = item_part_numbers.part_number_id 
        
        
        
        $join_sql
        
         where items.active = :active and branch_items.active = :assign and 
        (
        items.name like :name_keyword or 
        items.code like :code_keyword or 
        items.barcode like :barcode_keyword or
        brand_tag.tag like :brand_keyword or 
        group_tag.tag like :group_keyword or 
        category_tag.tag like :category_keyword or 
        part_number_tag.tag like :part_keyword  
        ) and branch_items.branch_id = :branch_id 
        ";


        $sql_data = array(
            ":active" => 1,
            ":assign" => 1,
            ":branch_id" => $this->assistant->client->logged_branch_id(),
            ":name_keyword" => "%".$search_keyword."%",
            ":code_keyword" => "%".$search_keyword."%",
            ":barcode_keyword" => "%".$search_keyword."%",
            ":brand_keyword" => "%".$search_keyword."%",
            ":group_keyword" => "%".$search_keyword."%",
            ":category_keyword" => "%".$search_keyword."%",
            ":part_keyword" => "%".$search_keyword."%",
            ":stock_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_stock_account(),
        );

        if ($branch_item_ids){
            $join_branch_item_ids = $this->assistant->crud->sql_in_maker($branch_item_ids);
            $sql .= " and branch_items.branch_item_id in($join_branch_item_ids) ";
        }



        if ($stock_required){
            $sql .= " and stock_update.accural_balance > :minimum_stock ";
            $sql_data[':minimum_stock'] = 1;


        }


        if ($inventory_type and !$branch_item_ids){
            $sql .= " and inventory_type_tag.tag = :inventory_type ";
            $sql_data[':inventory_type'] = $inventory_type_recommended_tags[$inventory_type];
        }

        $sql .= " group by branch_items.branch_item_id ";

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }


        if ($pos){
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemPosView());
        }
        else{
            $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemSelectizeView());
        }
        $debugger->data = $this->assistant->crud->retriever("branch_items",$columns,$sql,$sql_data,true);

        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_item_additional_fields_property();

        $item_ids = array();
        $query_branch_item_ids = array();
        foreach ($debugger->data as $item){
            $item_ids[] = $item['item_id'];
            $query_branch_item_ids[] = $item['branch_item_id'];
        }
        $unit_instance = new Unit($this->assistant->crud->connection);
        $items_units = $unit_instance->get_multiple_item_units($item_ids);

        
        $items_sizes = array();
        if ($setting_instance->item_additional_fields['size']) {
            $size_instance = new BranchItemSize($this->assistant->crud->connection);
            $items_sizes = $size_instance->get_multiple_branch_item_sizes($query_branch_item_ids,1);
        }

        $items_inventory_types = array();
        if ($this->manufacture) {
            $inventory_type_instance = new BranchItemInventoryType($this->assistant->crud->connection);
            $items_inventory_types = $inventory_type_instance->get_multiple_branch_item_inventory_types($query_branch_item_ids,1);
        }
        
        $items_combined_stocks = array();
        if ($this->manufacture and $setting_instance->item_additional_fields['size']) {
            $combined_stock_instance = new CombinedAdditionalStock($this->assistant->crud->connection);
            $items_combined_stocks = $combined_stock_instance->get_multiple_combined_additional_stocks($query_branch_item_ids);
        }





        $promotion_rules = (new PromotionRule($this->assistant->crud->connection))->get_multiple_item_promotion_rules($item_ids);
        $item_instance = new Item($this->assistant->crud->connection);

        $current_time = $this->assistant->time->current_time_stamp();

        foreach ($item_ids as $index => $item_id){
            $debugger->data[$index]['units'] = $array_instance->query_in_array($items_units,array(
                "item_id" => $item_id
            ),true);
            
            $debugger->data[$index]['selling_price'] = $this->assistant->number->amount($debugger->data[$index]['selling_price'],2);
            $debugger->data[$index]['purchase_price'] = $this->assistant->number->amount($debugger->data[$index]['purchase_price'],2);


            $debugger->data[$index]['promotion_status'] = 0;
            if ($debugger->data[$index]['promotion_start_time'] <= $current_time and $debugger->data[$index]['promotion_end_time'] >= $current_time ){
                $debugger->data[$index]['promotion_status'] = 1;
            }
            $debugger->data[$index]['bonus_rules'] = array();
            $debugger->data[$index]['bonus_amount'] = 0;
            $debugger->data[$index]['bonus_price'] = 0;
            $debugger->data[$index]['bonus_quantity'] = 0;

            if ($debugger->data[$index]['promotion_status']){
                $bonus_calculation = $item_instance->item_bonus_calculation(array_merge($debugger->data[$index],array(
                    "flat_quantity" => 1,
                    "flat_rate" => $debugger->data[$index]['selling_price'],
                    "rate" => $debugger->data[$index]['selling_price']
                )),$promotion_rules);

                $debugger->data[$index]['bonus_quantity'] = $bonus_calculation['bonus_quantity'];
                $debugger->data[$index]['bonus_amount'] = $bonus_calculation['bonus_amount'];
                $debugger->data[$index]['bonus_rules'] = $array_instance->query_in_array($promotion_rules,array("item_id" => $item_id),true);
                if ($bonus_calculation['bonus_amount'] and !$bonus_calculation['bonus_quantity']){
                    $get_data[$index]['bonus_price'] = $debugger->data[$index]['selling_price'] - $bonus_calculation['bonus_amount'];
                }
            }



        }

        if ($setting_instance->item_additional_fields['size']) {
            foreach ($query_branch_item_ids as $index => $branch_item_id) {
                $debugger->data[$index]['sizes'] = $array_instance->query_in_array($items_sizes, array(
                    "branch_item_id" => $branch_item_id
                ), true);
            }
        }
        
        if ($this->manufacture) {
            foreach ($query_branch_item_ids as $index => $branch_item_id) {
                $debugger->data[$index]['inventory_types'] = $array_instance->query_in_array($items_inventory_types, array(
                    "branch_item_id" => $branch_item_id
                ), true);
            }
        }

        if ($this->manufacture and $setting_instance->item_additional_fields['size']) {
            foreach ($query_branch_item_ids as $index => $branch_item_id) {
                $debugger->data[$index]['combined_stocks'] = $array_instance->query_in_array($items_combined_stocks, array(
                    "branch_item_id" => $branch_item_id
                ), true);
            }
        }

        

        if ($setting_instance->item_additional_fields['parts_number']) {
            $item_ids = array();
            foreach ($debugger->data as $item) {
                $item_ids[] = $item['item_id'];

            }

            $part_numbers = (new PartNumber($this->assistant->crud->connection))->get_multiple_item_part_numbers($item_ids);
            foreach ($debugger->data as $index => $item) {

                $part_number_names = array();
                $filter = $array_instance->query_in_array($part_numbers, array(
                    "item_id" => $item['item_id']
                ), true);
                foreach ($filter as $part_number) {
                    $part_number_names[] = $part_number['part_number'];
                }
                if (!$part_number_names) {
                    $part_number_names[] = "";
                }
                $part_number = join(", ", $part_number_names);
                $debugger->data[$index]['parts_number'] = $part_number;

            }
        }



        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $branch_item_ids ? 0 : 1);

        return $debugger;
    }

    public function add(){
        $id_maker_instance = new IdMaker($this->assistant->crud->connection);
        $id_maker_instance->create("branch_item",$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device(),$this->item_id);
        $this->branch_item_id = $id_maker_instance->generated_id;
        $this->stock = 0;
        $this->active = 1;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->average_rate = 0;
        return $this->assistant->crud->creator("branch_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }
    public function update_average_rate($average_rate,$item_id,$branch_id){
        $sql = "where item_id = :item_id and branch_id = :branch_id";
        return $this->assistant->crud->modifier("branch_items",$sql,array(
            'updates' => array(
                "average_rate" => $average_rate
            ),
            "condition_data" => array(
                ":item_id" => $item_id,
                ":branch_id" => $branch_id,
            )
        ));
    }

    public function update_status($active,$item_id,$branch_id){
        $sql = "where item_id = :item_id and branch_id = :branch_id";
        return $this->assistant->crud->modifier("branch_items",$sql,array(
            'updates' => array(
                "active" => $active
            ),
            "condition_data" => array(
                ":item_id" => $item_id,
                ":branch_id" => $branch_id,
            )
        ));
    }

    public function deactivate_all($item_id){
        $sql = "where item_id = :item_id ";
        return $this->assistant->crud->modifier("branch_items",$sql,array(
            'updates' => array(
                "active" => 0
            ),
            "condition_data" => array(
                ":item_id" => $item_id,
            )
        ));
    }


    public function get_assigned($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchItem\Model\BranchItemView());
        $sql = "where item_id = :item_id and active = :active ";
        $data = array(
            ":item_id" => $item_id,
            ":active" => 1,
        );
        return $this->assistant->crud->retriever("branch_items",$columns,$sql,$data,true);

    }

    public function assign(){
        if ($this->assigned){
            $result = true;
        }
        else{
            $result = $this->add();
        }
        return $result;
    }


    public function increment_form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'quantity' => 'required|numeric',
            'item_unit' => 'required',
            'date' => 'required|date',
            'price' => 'required|numeric|positive_number',
            "item_size" => "required",
            "item_inventory_type" => "required",
        ];
        $rules = array_merge($rules,$update_rules);

        if (!$this->settings->item_additional_fields['size']){
            unset($rules['item_size']);
        }
        if (!$this->manufacture){
            unset($rules['item_inventory_type']);
        }


        $validation = $validation_instance->validate($rules,array(

        ));
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function increment_form_data_collection(){
        $this->time = $this->assistant->time->current_time_stamp();
        $this->unit_id = $_REQUEST['item_unit'] ?? $this->unit_id;
        $this->size_id = $_REQUEST['item_size'] ?? $this->size_id;
        $this->inventory_type_id = $_REQUEST['item_inventory_type'] ?? $this->inventory_type_id;
        $this->item_id = $_REQUEST['item_id'] ?? $this->item_id;
        $this->branch_id = $_REQUEST['branch_id'] ?? $this->branch_id;
        $this->rate = $_REQUEST['price'] ?? $this->rate;
        $this->quantity = $_REQUEST['quantity'] ?? $this->quantity;

        $unit_instance = new Unit($this->assistant->crud->connection);
        $item_instance = new Item($this->assistant->crud->connection);
        $item_instance->update_config_properties($this->item_id);
        $this->flat_quantity = $unit_instance->item_unit_quantity($this->quantity,$this->unit_id,"default",$unit_instance->get_units($this->item_id),$item_instance->default_unit_id);
        $this->flat_rate = $unit_instance->item_unit_price($this->rate,$this->unit_id,"default",$unit_instance->get_units($this->item_id),$item_instance->default_unit_id);
        $this->item_name = $item_instance->name;


        if ($this->settings->item_additional_fields['size']){
            $branch_item_size_instance = new BranchItemSize($this->assistant->crud->connection);
            $branch_item_size_instance->update_properties($this->item_id,$this->branch_id,$this->size_id);
            $this->branch_item_size_id = $branch_item_size_instance->branch_item_size_id;
            $this->item_size_name = $branch_item_size_instance->size_name;
            if (!$this->branch_item_size_id){
                throw new Exception("Branch item size not assigned");
            }

        }

        if ($this->manufacture){
            $branch_item_inventory_type_instance = new BranchItemInventoryType($this->assistant->crud->connection);
            $branch_item_inventory_type_instance->update_properties($this->item_id,$this->branch_id,$this->inventory_type_id);
            $this->branch_item_inventory_type_id = $branch_item_inventory_type_instance->branch_item_inventory_type_id;
            $this->item_inventory_type_name = $branch_item_inventory_type_instance->inventory_type_name;
            if (!$this->branch_item_inventory_type_id){
                throw new Exception("Branch item inventory type not assigned");
            }
        }

        if ($this->settings->item_additional_fields['size'] and $this->manufacture) {
            $combined_additional_stock_instance = new CombinedAdditionalStock($this->assistant->crud->connection);
            $combined_additional_stock_instance->update_properties($this->item_id,$this->branch_id, $this->size_id, $this->inventory_type_id);
            $this->combined_stock_id = $combined_additional_stock_instance->combined_stock_id;
            if (!$this->combined_stock_id){
                throw new Exception("Branch item combined stock not assigned");
            }
        }

        
        
        return true;
    }

    public function save_increment_data(){
        $increment_instance = new BranchItemIncrement($this->assistant->crud->connection);
        $increment_instance->branch_item_id = $this->branch_item_id;
        $increment_instance->branch_item_inventory_type_id = $this->branch_item_inventory_type_id;
        $increment_instance->branch_item_size_id = $this->branch_item_size_id;
        $increment_instance->unit_id = $this->unit_id;
        $increment_instance->rate = $this->rate;
        $increment_instance->time = $this->time;
        $increment_instance->quantity = $this->quantity;
        $increment_instance->flat_quantity = $this->flat_quantity;
        $increment_instance->document_id = $this->document_id;
        $increment_instance->create();
    }


    public function generate_financial_accounts(){
        $setting_instance = $this->settings;
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->branch_id,$this->document_type_option_id);

        /// stock
        $description = "Stock increment ".$this->item_name;
        $advance_sources = array();

        if ($this->settings->item_additional_fields['size'] and $this->manufacture){
            $advance_sources[] = $this->combined_stock_id;
            $description .= ' - '.$this->item_size_name;
            $description .= " - ".$this->item_inventory_type_name;
        }
        elseif ($this->settings->item_additional_fields['size']){
            $advance_sources[] = $this->branch_item_size_id;
            $description .= ' - '.$this->item_size_name;
        }

        elseif ($this->manufacture){
            $advance_sources[] = $this->branch_item_inventory_type_id;
            $description .= " - ".$this->item_inventory_type_name;
        }

        $accounts_manager_instance->add_registry(58,'',$this->branch_item_id,$this->assistant->number->amount($this->quantity * $this->rate),$description,join(',',$advance_sources),'');

        return $accounts_manager_instance->execute();
    }

    public function generate_accounts(){
        $setting_instance = $this->settings;
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->stock_business_type_id,$this->branch_id,$this->document_type_option_id);
        $item_size_field_switch = $setting_instance->item_additional_fields['size'] ?? 0;

        /// stock
        $description = "Stock increment ".$this->item_name;
        $advance_sources = array();
        if ($this->settings->item_additional_fields['size'] and $this->manufacture){
            $advance_sources[] = $this->combined_stock_id;
            $description .= ' - '.$this->item_size_name;
            $description .= " - ".$this->item_inventory_type_name;
        }
        elseif ($this->settings->item_additional_fields['size']){
            $advance_sources[] = $this->branch_item_size_id;
            $description .= ' - '.$this->item_size_name;
        }

        elseif ($this->manufacture){
            $advance_sources[] = $this->branch_item_inventory_type_id;
            $description .= " - ".$this->item_inventory_type_name;
        }

        $accounts_manager_instance->add_registry(59,'',$this->branch_item_id,$this->flat_quantity,$description,join(',',$advance_sources),'',$this->flat_rate);

        return $accounts_manager_instance->execute();
    }




    public function stock_increment(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->increment_form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->increment_form_data_collection();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            $this->update_properties($this->item_id,$this->branch_id);

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                $this->assign();

                /// for accounts entry
                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->branch_id,'');
                $this->document_id = $document_info->document_id;

                $accounts = $this->generate_financial_accounts();
                if (!$accounts->status){
                    $debugger_instance->merge_issues_from_other($accounts);
                }

                $accounts = $this->generate_accounts();
                if (!$accounts->status){
                    $debugger_instance->merge_issues_from_other($accounts);
                }


                $this->save_increment_data();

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

}
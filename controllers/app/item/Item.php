<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/16/2021
 * Time: 11:10 AM
 */

class Item
{
    public $model;
    public $assistant;

    use \App\Item\Model\ItemTrait;

    public $category = "";
    public $brand = "";
    public $group_name = "";
    public $unit_name = "";
    public $default_unit_name = "";
    public $assignable_branches = array();
    public $assigned_branches = array();
    public $item_units = array();
    public $promotion_rules = array();
    public $promotion_start_date = "";
    public $promotion_start_hour = "";
    public $promotion_end_date = "";
    public $promotion_end_hour = "";
    public $rack_id = "";
    public $rack = "";
    public $rack_ids = array();
    public $part_number = "";
    public $part_number_ids = array();
    public $size = "";
    public $size_ids = array();
    public $sizes = array();
    
    public $inventory_type = "";
    public $inventory_type_ids = array();
    public $inventory_types = array();
    

    public $item_additional_fields = array();
    public $manufacture = 0;
    public $settings;

    public function __construct($connection = null)
    {
        $this->model = new App\Item\Model\Item();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();
        $this->settings->update_required_document_property();
        $this->item_additional_fields = $this->settings->item_additional_fields;
        $this->manufacture = $this->settings->is_manufacture_switch_on();


    }

    public function update_properties($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemView());
        $sql = "
        left join tags as brand_tag on brand_tag.id = items.brand_id   
        left join tags as group_tag on group_tag.id = items.group_id   
        left join tags as category_tag on category_tag.id = items.category_id   
        
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id    
        where items.item_id = :item_id";
        $data = array(
            ":item_id" => $item_id,
        );

//        echo $columns;
        $result = $this->assistant->crud->retriever("items",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        $item_unit_instance = new Unit($this->assistant->crud->connection);
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $this->item_units = $item_unit_instance->get_units($this->item_id);
        $this->assigned_branches = $branch_item_instance->get_assigned($this->item_id);
        $this->promotion_rules_property_update();

        if ($this->item_additional_fields['rack']){
            $racks = (new Rack($this->assistant->crud->connection))->get_racks($this->item_id);
            $rack_names = array();
            foreach ($racks as $rack){
                $this->rack_ids[] = $rack['rack_id'];
                $rack_names[] = $rack['rack_name'];
            }
            if (!$rack_names){
                $rack_names[] = "Uncategorized";

            }
            $this->rack = join(",",$rack_names);
        }

        if ($this->item_additional_fields['parts_number']) {

            $part_numbers = (new PartNumber($this->assistant->crud->connection))->get_part_numbers($this->item_id);
            $part_names = array();
            foreach ($part_numbers as $part) {
                $this->part_number_ids[] = $part['part_number_id'];
                $part_names[] = $part['part_number'];
            }

            if (!$part_names) {
//            $part_names[] = "Uncategorized";

            }
            $this->part_number = join(",", $part_names);
        }

        if ($this->item_additional_fields['size']) {

            $item_sizes = (new ItemSize($this->assistant->crud->connection))->get_item_sizes($this->item_id);
            $size_names = array();
            foreach ($item_sizes as $size) {
                $this->size_ids[] = $size['size_id'];
                $size_names[] = $size['size'];
            }
            $this->size = join(",", $size_names);
            $this->sizes = $item_sizes;
        }
        
        if ($this->manufacture) {

            $item_inventory_types = (new ItemInventoryType($this->assistant->crud->connection))->get_item_inventory_types($this->item_id);
            $inventory_type_names = array();
            foreach ($item_inventory_types as $inventory_type) {
                $this->inventory_type_ids[] = $inventory_type['inventory_type_id'];
                $inventory_type_names[] = $inventory_type['inventory_type'];
            }
            $this->inventory_type = join(",", $inventory_type_names);
            $this->inventory_types = $item_inventory_types;
        }
        
        
        


        return true;

    }

    public function update_config_properties($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemConfigView());
        $sql = "
        where items.item_id = :item_id";
        $data = array(
            ":item_id" => $item_id,
        );

        $result = $this->assistant->crud->retriever("items",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function get_item_by_barcode($code){
        $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemSimpleView());
        $sql = "
        where items.code = :code or items.barcode = :barcode";
        $data = array(
            ":code" => $code,
            ":barcode" => $code,
        );

        return $this->assistant->crud->retriever("items",$columns,$sql,$data);

    }



    public function default_unit_id($item_id){

        $result = $this->assistant->crud->retriever("items","default_unit_id","where item_id = :item_id",array(
            ":item_id" => $item_id
        ));
        return $result ? $result['default_unit_id'] : 0;
    }
    public function item_bonus_calculation($item,$promotion_rules){
        $result = array(
            'bonus_id' => 0,
            'bonus_quantity' => 0,
            'bonus_amount' => 0,
        );
        $array_instance = new ArrayAction();
        $number_instance = $this->assistant->number;
        /// bonus calculation
        if ($item['promotion_status']){
            $rule_of_bonus = array();

            $item_bonus_rules = $array_instance->query_in_array($promotion_rules,array(
                "item_id" => $item['item_id']
            ),true);

            if ($item_bonus_rules){
                if ($item['promotion_category'] == "manual"){
                    $item_bonus_rules = $array_instance->aasort_by_order($item_bonus_rules,"sale_quantity","desc");

                    foreach ($item_bonus_rules as $rule){
                        if ($rule['sale_quantity'] <= $item['flat_quantity']){
                            $rule_of_bonus = $rule;
                            break;
                        }
                    }
                }
                else{
                    $rule_of_bonus = $item_bonus_rules[0];
                }
            }
            if ($rule_of_bonus){
                $result['bonus_id'] = $rule_of_bonus['id'];

                if ($rule_of_bonus['bonus_category'] == "ratio"){
                    $number_of_stage = 0;
                    $depend_on_amount = $rule_of_bonus['sale_quantity'];
                    $bonus_type = $rule_of_bonus['bonus_type'];

                    if ($number_instance->is_divisional($item['flat_quantity'],$depend_on_amount)){
                        $number_of_stage = floor($item['flat_quantity'] / $depend_on_amount);
                    }

                    if ($bonus_type == "quantity"){

                        $result['bonus_quantity'] = $number_of_stage * $rule_of_bonus['amount'];
                        $result['bonus_amount'] = $result['bonus_quantity'] * $item['flat_rate'];
                    }
                    else{
                        $result['bonus_amount'] = $number_of_stage * $rule_of_bonus['amount'];
                    }

                }
                else{
                    $bonus_type = $rule_of_bonus['bonus_type'];

                    if ($bonus_type == "quantity"){
                        $result['bonus_quantity'] = $rule_of_bonus['amount'];
                        $result['bonus_amount'] = $result['bonus_quantity'] * $item['flat_rate'];
                    }
                    else{
                        $result['bonus_amount'] = $rule_of_bonus['amount'];
                    }
                }
            }

        }
        return $result;
    }

    public function promotion_rules_property_update(){
        $promotion_rule_instance = new PromotionRule($this->assistant->crud->connection);

        $this->promotion_start_date = $this->assistant->time->text_date_time("Y-m-d",$this->promotion_start_time);
        $this->promotion_start_hour = $this->assistant->time->text_date_time("H:i",$this->promotion_start_time);

        $this->promotion_end_date = $this->assistant->time->text_date_time("Y-m-d",$this->promotion_end_time);
        $this->promotion_end_hour = $this->assistant->time->text_date_time("H:i",$this->promotion_start_time);

        /// promotion rules
        $this->promotion_rules = $promotion_rule_instance->get_promotion_rules($this->item_id);

        $current_time = $this->assistant->time->current_time_stamp();
        $this->promotion_status = 0;
        if ($this->promotion_start_time <= $current_time and $this->promotion_end_time >= $current_time ){
            $this->promotion_status = 1;
        }

    }

    public function get_item(){
        $this->selling_price = $this->assistant->number->amount($this->selling_price,2);
        $this->purchase_price = $this->assistant->number->amount($this->purchase_price,2);
        $this->vat_amount = $this->assistant->number->amount($this->vat_amount,2);
        return $this->assistant->crud->object_vars_by_model(new App\Item\Model\ItemPropertyView(),$this);

    }

    public function data_table_format_list($requirement=array()){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $enrolment_data = $requirement['enrolment_data'] ?? 0;

        $data_table = new DataTable("items");
        try{
            $data_table->column_update("brand","brand_tag.tag");
            if ($this->item_additional_fields['rack'] and $data_table->is_column_exist('rack')){
                $data_table->column_update("rack","rack_tag.tag");
            }
            if ($this->item_additional_fields['parts_number'] and $data_table->is_column_exist('parts_number')) {
                $data_table->column_update("parts_number", "part_number_tag.tag");
            }
            
            if ($this->item_additional_fields['size'] and $data_table->is_column_exist('size')) {
                $data_table->column_update("size", "size_tag.tag");
            }
            
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemDataTableView());
        if ($enrolment_data){
            $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemDataTableEnrolmentView());
        }

        $sql = " left join tags as brand_tag on brand_tag.id = items.brand_id 
        
        left join item_racks on item_racks.item_id = items.item_id 
        left join tags as rack_tag on rack_tag.id = item_racks.rack_id 
        
        left join item_part_numbers on item_part_numbers.item_id = items.item_id 
        left join tags as part_number_tag on part_number_tag.id = item_part_numbers.part_number_id 
        
        left join item_sizes on item_sizes.item_id = items.item_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        
        ";
        if ($enrolment_data){
            $sql .= " left join branch_items on branch_items.item_id = items.item_id and branch_items.branch_id ='".$this->assistant->client->logged_branch_id()."' ";
        }
        $sql .= "where  items.active != :delete ";
        if ($data_table->like_sql){
            $sql .= " and $data_table->like_sql";
        }
        $sql .= " group by items.item_id $data_table->order_sql ";
        $data = array(
            ":delete" => 2,
        );
        $data = array_merge($data,$data_table->sql_bind_data);
        $debugger->data = $data_table->get_formatted_data($sql,$data,$columns);

        $item_ids = array();
        foreach ($debugger->data['data'] as $item){
            $item_ids[] = $item['item_id'];

        }
        $racks = array();
        $part_numbers = array();
        $sizes = array();
        if ($this->item_additional_fields['rack']){
            $racks = (new Rack($this->assistant->crud->connection))->get_multiple_item_racks($item_ids);
        }
        if ($this->item_additional_fields['parts_number']){
            $part_numbers = (new PartNumber($this->assistant->crud->connection))->get_multiple_item_part_numbers($item_ids);
        }
        if ($this->item_additional_fields['size']){
            $sizes = (new ItemSize($this->assistant->crud->connection))->get_multiple_item_sizes($item_ids);
        }


        if ($this->item_additional_fields['rack'] or $this->item_additional_fields['size'] or $this->item_additional_fields['parts_number'] ){


            foreach ($debugger->data['data'] as $index => $item){

                if ($this->item_additional_fields['rack']) {
                    $rack_names = array();
                    $filter = $array_instance->query_in_array($racks, array(
                        "item_id" => $item['item_id']
                    ), true);
                    foreach ($filter as $rack) {
                        $rack_names[] = $rack['rack_name'];
                    }
                    if (!$rack_names) {
                        $rack_names[] = "Uncategorized";
                    }
                    $rack = join(", ", $rack_names);
                    $debugger->data['data'][$index]['rack'] = $rack;
                }

                if ($this->item_additional_fields['parts_number']) {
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
                    $debugger->data['data'][$index]['parts_number'] = $part_number;
                }
                
                if ($this->item_additional_fields['size']) {
                    $size_names = array();
                    $filter = $array_instance->query_in_array($sizes, array(
                        "item_id" => $item['item_id']
                    ), true);
                    foreach ($filter as $size) {
                        $size_names[] = $size['size'];
                    }
                    if (!$size_names) {
                        $size_names[] = "";
                    }
                    $size = join(", ", $size_names);
                    $debugger->data['data'][$index]['size'] = $size;
                }
                

            }
        }

        $debugger->status = 1;
        return $debugger;

    }

    public function items_basic_data($item_ids){
        $join_item_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $sql = "left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
         where items.item_id in($join_item_ids)";
        $sql_data = array();
        $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemBasicView());

        return $this->assistant->crud->retriever("items",$columns,$sql,$sql_data,true);
    }

    public function estimate_items($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $inventory_type_recommended_tags = (new ItemInventoryType())->recommended_tags;
        $search_keyword = $requirement['search_keyword'] ?? '';
        $search_keyword = trim($search_keyword);
        $item_ids = $requirement['item_ids'] ?? '';
        $branch_id = $requirement['branch_id'] ?? '';
        $inventory_type = $requirement['inventory_type'] ?? '';
        if (gettype($item_ids) != 'array'){
            $item_ids = explode(",",$item_ids);
        }

        $item_ids = $array_instance->remove_empty_elements($item_ids);

        $sql = " 
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        
        left join item_part_numbers on item_part_numbers.item_id = items.item_id 
        left join tags as part_number_tag on part_number_tag.id = item_part_numbers.part_number_id 
        
        left join item_inventory_types on item_inventory_types.item_id = items.item_id and item_inventory_types.active = '1'
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
       
        left join tags as brand_tag on brand_tag.id = items.brand_id  
        left join tags as group_tag on group_tag.id = items.group_id 
        left join tags as category_tag on category_tag.id = items.group_id 
         where items.active = :active and 
        (
        items.name like :name_keyword or 
        items.code like :code_keyword or 
        items.barcode like :barcode_keyword or
        brand_tag.tag like :brand_keyword or 
        group_tag.tag like :group_keyword or 
        category_tag.tag like :category_keyword or
        part_number_tag.tag like :part_keyword 
        ) 
        ";


        $sql_data = array(
            ":active" => 1,
            ":name_keyword" => "%".$search_keyword."%",
            ":code_keyword" => "%".$search_keyword."%",
            ":barcode_keyword" => "%".$search_keyword."%",
            ":brand_keyword" => "%".$search_keyword."%",
            ":group_keyword" => "%".$search_keyword."%",
            ":category_keyword" => "%".$search_keyword."%",
            ":part_keyword" => "%".$search_keyword."%",
        );

        if ($item_ids){
            $join_item_ids = $this->assistant->crud->sql_in_maker($item_ids);
            $sql .= " and items.item_id in($join_item_ids) ";
        }

        if ($inventory_type){
            $sql .= " and inventory_type_tag.tag = :inventory_type ";
            $sql_data[':inventory_type'] = $inventory_type_recommended_tags[$inventory_type];
        }

        $sql .= " group by items.item_id limit $skip,$limit ";

        $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemSelectizeView());
        $debugger->data = $this->assistant->crud->retriever("items",$columns,$sql,$sql_data,true);


        $search_item_ids = array();
        foreach ($debugger->data as $item) {
            $search_item_ids[] = $item['item_id'];

        }

        if ($this->item_additional_fields['parts_number']) {
            $part_numbers = (new PartNumber($this->assistant->crud->connection))->get_multiple_item_part_numbers($search_item_ids);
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

        $items_sizes = array();
        if ($this->item_additional_fields['size']) {
            $size_instance = new ItemSize($this->assistant->crud->connection);
            $items_sizes = $size_instance->get_multiple_item_sizes($search_item_ids);
        }

        $items_inventory_types = array();
        if ($this->manufacture) {
            $inventory_type_instance = new ItemInventoryType($this->assistant->crud->connection);
            $items_inventory_types = $inventory_type_instance->get_multiple_item_inventory_types($search_item_ids);
        }

        if ($this->item_additional_fields['size']) {
            foreach ($search_item_ids as $index => $item_id) {
                $debugger->data[$index]['sizes'] = $array_instance->query_in_array($items_sizes, array(
                    "item_id" => $item_id
                ), true);
            }
        }

        if ($this->manufacture) {
            foreach ($search_item_ids as $index => $item_id) {
                $debugger->data[$index]['inventory_types'] = $array_instance->query_in_array($items_inventory_types, array(
                    "item_id" => $item_id
                ), true);
            }
        }


        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $item_ids ? 0 : 1);

        return $debugger;
    }
    public function items_with_stock_value($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();

        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $inventory_account = $accounts_mask_instance->get_mask_account_id("inventory",$accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id));
        $stock_account = $accounts_mask_instance->get_mask_account_id("stock",$accounts_mask_instance->get_accounts_mask_list($this->settings->stock_business_type_id));


        $search_keyword = $requirement['search_keyword'] ?? '';
        $search_keyword = trim($search_keyword);
        $item_ids = $requirement['item_ids'] ?? '';
        $branch_id = $requirement['branch_id'] ?? '';
        $category = $requirement['category'] ?? '';
        $group = $requirement['group'] ?? '';
        $brand = $requirement['brand'] ?? '';
        $size = $requirement['size'] ?? '';
        $inventory_type = $requirement['inventory_type'] ?? '';
        $active_status = $requirement['active_status'] ?? 1;
        if (gettype($item_ids) != 'array'){
            $item_ids = explode(",",$item_ids);
        }

        $item_ids = $array_instance->remove_empty_elements($item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemStockValueView());

        $join_sql = "";

        $size_join_sql = "
        left join branch_item_sizes on branch_item_sizes.branch_item_id = branch_items.branch_item_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
            
        ";

        $inventory_type_join_sql = "
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_id = branch_items.branch_item_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
       
            
        ";

        $combined_stock_join_sql = "
        left join combined_additional_stocks on 
        combined_additional_stocks.branch_item_id = branch_items.branch_item_id and 
        combined_additional_stocks.size_id = branch_item_sizes.item_size_id and 
        combined_additional_stocks.inventory_type_id = branch_item_inventory_types.item_inventory_type_id 
       
        ";





        if ($this->item_additional_fields['size']){
            $join_sql .= $size_join_sql;
            $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemSizeStockValueView());
        }

        if ($this->manufacture){
            $join_sql .= $inventory_type_join_sql;
            $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemInventoryTypeStockValueView());

        }

        if ($this->item_additional_fields['size'] and $this->manufacture){
            $join_sql .= $combined_stock_join_sql;
            $columns = $this->assistant->crud->columns_by_model(new App\Item\Model\ItemSizeAndInventoryTypeStockValueView());

        }



        if ($this->item_additional_fields['size'] and $this->manufacture){
            $join_sql .= "
             
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = combined_additional_stocks.combined_stock_id and stock_update.connector_id = '' and stock_update.user_id = ''   
            
            left join accounts_last_updates as value_stock_update on value_stock_update.service_id = branch_items.branch_item_id and 
            value_stock_update.account_id = :value_stock_account_id and value_stock_update.branch_id = branch_items.branch_id and 
            value_stock_update.additional_service_id = combined_additional_stocks.combined_stock_id and value_stock_update.connector_id = '' and value_stock_update.user_id = ''   
           
            ";
        }

        elseif ($this->item_additional_fields['size']){
            $join_sql .= "
            
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = branch_item_sizes.branch_item_size_id and stock_update.connector_id = '' and stock_update.user_id = ''   
            
            left join accounts_last_updates as value_stock_update on value_stock_update.service_id = branch_items.branch_item_id and 
            value_stock_update.account_id = :value_stock_account_id and value_stock_update.branch_id = branch_items.branch_id and 
            value_stock_update.additional_service_id = branch_item_sizes.branch_item_size_id and value_stock_update.connector_id = '' and value_stock_update.user_id = ''   
                
            ";

        }
        elseif ($this->manufacture){
            $join_sql .= "
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = branch_item_inventory_types.branch_item_inventory_type_id and stock_update.connector_id = '' and stock_update.user_id = ''   
            
            left join accounts_last_updates as value_stock_update on value_stock_update.service_id = branch_items.branch_item_id and 
            value_stock_update.account_id = :value_stock_account_id and value_stock_update.branch_id = branch_items.branch_id and 
            value_stock_update.additional_service_id = branch_item_inventory_types.branch_item_inventory_type_id and value_stock_update.connector_id = '' and value_stock_update.user_id = ''   
                    
            
            ";
        }

        else if (!$this->item_additional_fields['size'] and !$this->manufacture){
            $join_sql .= "
            left join accounts_last_updates as stock_update on stock_update.service_id = branch_items.branch_item_id and 
            stock_update.account_id = :stock_account_id and stock_update.branch_id = branch_items.branch_id and 
            stock_update.additional_service_id = '' and stock_update.connector_id = '' and stock_update.user_id = ''   
            
            left join accounts_last_updates as value_stock_update on value_stock_update.service_id = branch_items.branch_item_id and 
            value_stock_update.account_id = :value_stock_account_id and value_stock_update.branch_id = branch_items.branch_id and 
            value_stock_update.additional_service_id = '' and value_stock_update.connector_id = '' and value_stock_update.user_id = ''   
            
            
            ";
        }

        $sql = " left join branch_items on branch_items.item_id = items.item_id
        
        $join_sql
        
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id  
        left join tags as group_tag on group_tag.id = items.group_id 
        left join tags as category_tag on category_tag.id = items.category_id 
        
        
        
         where branch_items.active = :assign_active 
        ";


        $sql_data = array(
            ":assign_active" => 1,

            ":stock_account_id" => $stock_account,
            ":value_stock_account_id" => $inventory_account,
        );



        if ($item_ids){
            $join_item_ids = $this->assistant->crud->sql_in_maker($item_ids);
            $sql .= " and items.item_id in($join_item_ids) ";
        }


        if ($branch_id){
            $sql .= " and branch_items.branch_id = :branch_id ";
            $sql_data[':branch_id'] = $branch_id;
        }

        if ($brand){
            $sql .= " and items.brand_id = :brand_id ";
            $sql_data[':brand_id'] = $brand;
        }
        if ($category){
            $sql .= " and items.category_id = :category_id ";
            $sql_data[':category_id'] = $category;
        }
        if ($group){
            $sql .= " and items.group_id = :group_id ";
            $sql_data[':group_id'] = $group;
        }

        if ($size){
            $sql .= " and item_sizes.size_id = :size_id ";
            $sql_data[':size_id'] = $size;
        }

        if ($inventory_type){
            $sql .= " and item_inventory_types.inventory_type_id = :inventory_type_id ";
            $sql_data[':inventory_type_id'] = $inventory_type;
        }

        if ($active_status == 2){
            $sql .= " and items.active != :active";
            $sql_data[':active'] = 2;
        }
        else{
            $sql .= " and items.active = :active";
            $sql_data[':active'] = $active_status;
        }




        if ($this->manufacture and $this->item_additional_fields['size']) {
            $sql .= "  group by items.item_id,item_inventory_types.id,item_sizes.id having total_assigned > 0";
        }
        else{
            if ($this->item_additional_fields['size']) {
                $sql .= "  group by items.item_id,item_sizes.id having total_assigned > 0";
            }
            elseif ($this->manufacture) {
                $sql .= "  group by items.item_id,item_inventory_types.id having total_assigned > 0";
            }

            else{
                $sql .= "  group by items.item_id having total_assigned > 0";
            }
        }


        if ($limit){
            $sql .= " limit $skip,$limit ";
        }

        $debugger->data = $this->assistant->crud->retriever("items",$columns,$sql,$sql_data,true);

        $item_ids = array();
        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['total_stock'] = $this->assistant->number->amount($item['total_stock']);
            $debugger->data[$index]['total_stock_value'] = $this->assistant->number->amount($item['total_stock_value']);

            $item_ids[] = $item['item_id'];
        }
        if ($this->item_additional_fields['parts_number']) {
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
        $debugger->add_property("limit_action", $item_ids ? 0 : 1);

        return $debugger;
    }
    public function add(){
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


            if ($this->is_barcode_exist()){
                $debugger_instance->add_message("Barcode exist");
            }
            if ($this->is_style_exist()){
                $debugger_instance->add_message("Style exist");
            }

            if ($this->is_code_exist()){
                $debugger_instance->add_message("Item Code exist");
            }
            if ($this->is_model_number_exist()){
                $debugger_instance->add_message("Model number exist");
            }
            $image_upload = $this->save_images();
            if (!$image_upload->status){
                $debugger_instance->merge_issues_from_other($image_upload);
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $id_maker_instance = new IdMaker($this->assistant->crud->connection);
                $member_id_maker_instance = new MemberIdMaker($this->assistant->crud->connection);

                /// make item id
                $id_maker_instance->create('item',$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device());
                $this->item_id = $id_maker_instance->generated_id;

                // make member id
                $member_id_maker_instance->create('item',$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device());
                $this->member_id = $member_id_maker_instance->generated_id;

                //save unit
                $this->save_unit();

                if ($this->item_additional_fields['rack']) {
                    //save rack
                    $this->save_rack();
                }

                if ($this->item_additional_fields['parts_number']) {
                    //save part number
                    $this->save_part_number();
                }


                //save branch item
                $this->add_to_branch();

                if ($this->item_additional_fields['size']) {
                    //save size
                    $this->save_item_size();
                    //save branch item size
                    $this->assign_branch_item_size();
                }
                if ($this->manufacture){
                    //save inventory_type
                    $this->save_item_inventory_type();
                    //save branch item inventory_type
                    $this->assign_branch_item_inventory_type();
                }

                if ($this->manufacture and $this->item_additional_fields['size']){
                    $this->assign_combined_additional_stock();
                }

                //save item
                $this->assistant->crud->creator("items",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $debugger_instance->data['member_id'] = $this->member_id;
                $debugger_instance->add_property('member_id',$this->member_id);
                $debugger_instance->add_property('item_id',$this->item_id);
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
    public function update(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            // যেহেতু edit request তাই Form data এর মধ্যে item_id field আছে
            // Default value দিয়ে দিলাম
            $this->update_properties($_REQUEST['item_id'] ?? $this->item_id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            if ($this->is_barcode_exist()){
                $debugger_instance->add_message("Barcode exist");
            }
            if ($this->is_code_exist()){
                $debugger_instance->add_message("Item Code exist");
            }
            if ($this->is_model_number_exist()){
                $debugger_instance->add_message("Model number exist");
            }
            if ($this->is_style_exist()){
                $debugger_instance->add_message("Style exist");
            }

            $image_upload = $this->save_images();
            if (!$image_upload->status){
                $debugger_instance->merge_issues_from_other($image_upload);
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                /// update default unit name
                $this->update_default_unit();

                if ($this->item_additional_fields['rack']) {
                    //delete before racks
                    (new Rack($this->assistant->crud->connection))->delete_racks($this->item_id);
                    //save rack
                    $this->save_rack();
                }

                if ($this->item_additional_fields['parts_number']) {
                    //delete before part number
                    (new PartNumber($this->assistant->crud->connection))->delete_part_numbers($this->item_id);
                    //save part
                    $this->save_part_number();
                }



                // assign branch item
                $this->assign_to_branch();

                if ($this->item_additional_fields['size']) {
                    //save size
                    $this->save_item_size();
                    //save branch item size
                    $this->assign_branch_item_size();

                }

                if ($this->manufacture){
                    //save inventory_type
                    $this->save_item_inventory_type();
                    //save branch item inventory_type
                    $this->assign_branch_item_inventory_type();
                }

                if ($this->manufacture and $this->item_additional_fields['size']){
                    $this->assign_combined_additional_stock();
                }


                //update item
                $sql = "where item_id = :item_id ";
                $this->assistant->crud->modifier("items",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":item_id" => $this->item_id
                    )
                ));

                $debugger_instance->data['item_id'] = $this->item_id;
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
    public function save_unit(){
        $unit_instance =  new Unit($this->assistant->crud->connection);
        //save unit
        $unit_instance->unit_name = $this->unit_name;
        $unit_instance->item_id = $this->item_id;
        $unit_instance->unit_amount = 1;
        $unit_instance->create();
        $this->default_unit_id = $unit_instance->id;
        return true;
    }
    public function save_rack(){
        $rack_instance =  new Rack($this->assistant->crud->connection);
        //save rack
        foreach ($this->rack_ids as $rack_id){
            $rack_instance->rack_id = $rack_id;
            $rack_instance->item_id = $this->item_id;
            $rack_instance->create();
        }

        return true;
    }
    public function save_part_number(){
        $part_number_instance =  new PartNumber($this->assistant->crud->connection);
        //save part_number
        foreach ($this->part_number_ids as $part_number_id){
            $part_number_instance->part_number_id = $part_number_id;
            $part_number_instance->item_id = $this->item_id;
            $part_number_instance->create();
        }

        return true;
    }

    public function save_item_size(){
        $array_instance = new ArrayAction();
        $item_size_instance =  new ItemSize($this->assistant->crud->connection);
        $before_sizes = $item_size_instance->get_item_sizes($this->item_id,0);
        $new_sizes = array();
        $updatable_sizes = array();

        $item_size_instance->delete_item_sizes($this->item_id);


        foreach ($this->size_ids as $item_size_id){
            if (!$array_instance->query_in_array($before_sizes,array("size_id" => $item_size_id))){
                $new_sizes[] = $item_size_id;
            }
            else{
                $updatable_sizes[] = $item_size_id;
            }
        }

        //save new item_size
        foreach ($new_sizes as $item_size_id){
            $item_size_instance->size_id = $item_size_id;
            $item_size_instance->item_id = $this->item_id;
            $item_size_instance->create();
        }

        //update item_size
        foreach ($updatable_sizes as $item_size_id){
            $item_size_instance->active_item_size($item_size_id,$this->item_id);
        }

        return true;
    }
    
    public function save_item_inventory_type(){
        $array_instance = new ArrayAction();
        $item_inventory_type_instance =  new ItemInventoryType($this->assistant->crud->connection);
        $before_inventory_types = $item_inventory_type_instance->get_item_inventory_types($this->item_id,0);
        $new_inventory_types = array();
        $updatable_inventory_types = array();

        $item_inventory_type_instance->delete_item_inventory_types($this->item_id);


        foreach ($this->inventory_type_ids as $item_inventory_type_id){
            if (!$array_instance->query_in_array($before_inventory_types,array("inventory_type_id" => $item_inventory_type_id))){
                $new_inventory_types[] = $item_inventory_type_id;
            }
            else{
                $updatable_inventory_types[] = $item_inventory_type_id;
            }
        }

        //save new item_inventory_type
        foreach ($new_inventory_types as $item_inventory_type_id){
            $item_inventory_type_instance->inventory_type_id = $item_inventory_type_id;
            $item_inventory_type_instance->item_id = $this->item_id;
            $item_inventory_type_instance->create();
        }

        //update item_inventory_type
        foreach ($updatable_inventory_types as $item_inventory_type_id){
            $item_inventory_type_instance->active_item_inventory_type($item_inventory_type_id,$this->item_id);
        }

        return true;
    }
    
    

    public function update_default_unit(){
        $unit_instance =  new Unit($this->assistant->crud->connection);
        $unit_instance->id = $this->default_unit_id;
        $unit_instance->unit_name = $this->unit_name;
        $unit_instance->unit_amount = 1;
        //update unit
        $unit_instance->update();
        return true;
    }

    public function add_to_branch(){
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        foreach ($this->assignable_branches as $branch_id){
            $branch_item_instance->branch_id = $branch_id;
            $branch_item_instance->item_id = $this->item_id;
            // save branch item
            $branch_item_instance->add();

        }

        return true;

    }

    public function assign_to_branch(){
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        //যেগুলো নাই সেগুলো  Add হবে।
        foreach ($this->assignable_branches as $branch_id){
            $branch_item_instance->update_properties($this->item_id,$branch_id);
            $branch_item_instance->branch_id = $branch_id;
            $branch_item_instance->item_id = $this->item_id;

            // save branch item
            $branch_item_instance->assign();

        }
        /// সবগুলো  Deactive করে দিলাম।
        $branch_item_instance->deactivate_all($this->item_id);

        //যেগুলো  Select  করা হয়েছে শুধু সেগুলোকে Active করে দিলাম
        foreach ($this->assignable_branches as $branch_id){
            //update status
            $branch_item_instance->update_status(1,$this->item_id,$branch_id);

        }
        return true;

    }
    
    public function assign_branch_item_size(){
        $branch_item_size_instance = new BranchItemSize($this->assistant->crud->connection);
        //যেগুলো নাই সেগুলো  Add হবে।
        foreach ($this->assignable_branches as $branch_id){
            $branch_item_size_instance->assign($this->item_id,$branch_id);
        }
        return true;
    }
    
    public function assign_branch_item_inventory_type(){
        $branch_item_inventory_type_instance = new BranchItemInventoryType($this->assistant->crud->connection);
        //যেগুলো নাই সেগুলো  Add হবে।
        foreach ($this->assignable_branches as $branch_id){
            $branch_item_inventory_type_instance->assign($this->item_id,$branch_id);
        }
        return true;
    }

    public function assign_combined_additional_stock(){
        $branch_item_size_instance = new BranchItemSize($this->assistant->crud->connection);
        $branch_item_inventory_type_instance = new BranchItemInventoryType($this->assistant->crud->connection);

        $combined_stock_instance = new CombinedAdditionalStock($this->assistant->crud->connection);



        foreach ($this->assignable_branches as $branch_id){
            $branch_item_sizes = $branch_item_size_instance->get_branch_item_sizes($this->item_id,$branch_id);
            $branch_item_inventory_types = $branch_item_inventory_type_instance->get_branch_item_inventory_types($this->item_id,$branch_id);

            foreach ($branch_item_sizes as $item_size){
                foreach ($branch_item_inventory_types as $inventory_type){
                    $combined_stock_instance->update_properties($this->item_id,$branch_id,$item_size['item_size_id'],$inventory_type['item_inventory_type_id']);
                    $combined_stock_instance->branch_item_id = $item_size['branch_item_id'];
                    $combined_stock_instance->assign();
                }
            }
        }


        //যেগুলো নাই সেগুলো  Add হবে।
        foreach ($this->assignable_branches as $branch_id){
            $branch_item_inventory_type_instance->assign($this->item_id,$branch_id);
        }
        return true;
    }

    



    public function promotion_update($item_id,$status,$start_time="",$end_time="",$promotion_category=""){

        return $this->assistant->crud->modifier("items","where item_id = :item_id",array(
            "updates" => array(
                "promotion_status" => $status,
                "promotion_start_time" => $start_time,
                "promotion_end_time" => $end_time,
                "promotion_category" => $promotion_category,
            ),
            "condition_data" => array(
                ":item_id" => $item_id

            )
        ));
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'item_name' => 'required',
            'vat' => 'required|numeric|positive_number',
            'vat_type' => 'required',
            'selling_price' => 'required|numeric|min:1|positive_number',
            'item_unit' => 'required',
            'notification_amount' => 'numeric|positive_number',
            'purchase_price' => 'numeric|positive_number',
            'offer_price' => 'numeric|positive_number',
            'group_id' => 'required',
            'brand' => 'required',
            'model_number' => 'required',
            'style' => 'required',
            'rack_id' => 'required',
            'sizes' => 'required',
            'inventory_types' => 'required',
        ];
        $rules = array_merge($rules,$update_rules);
        if (isset($_REQUEST['from_document'])){
            unset($rules['group_id']);
        }
        if (!$this->item_additional_fields['rack']) {
            unset($rules['rack_id']);
        }
        if (!$this->item_additional_fields['model_number']) {
            unset($rules['model_number']);
        }
        if (!$this->item_additional_fields['size']) {
            unset($rules['sizes']);
        }
        if (!$this->item_additional_fields['style']) {
            unset($rules['style']);
        }

        if (!$this->manufacture) {
            unset($rules['inventory_types']);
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

    public function is_code_exist(){
        if (!$this->code){
            return false;
        }
        $sql = " where code = :code and active != :active ";

        $sql_data = array(
            ":code" => $this->code,
            ":active" => 2,
        );

        /// editable is true code will be with not self item id
        if ($this->item_id){
            $sql .= " and item_id != :item_id";
            $sql_data[":item_id"] = $this->item_id;
        }
        return $this->assistant->crud->retriever("items","id",$sql,$sql_data,false);

    }
    public function is_style_exist(){
        if (!$this->style){
            return false;
        }
        $sql = " where style = :style and active != :active ";

        $sql_data = array(
            ":style" => $this->style,
            ":active" => 2,
        );

        /// editable is true code will be with not self item id
        if ($this->item_id){
            $sql .= " and item_id != :item_id";
            $sql_data[":item_id"] = $this->item_id;
        }
        return $this->assistant->crud->retriever("items","id",$sql,$sql_data,false);

    }

    public function is_model_number_exist(){
        if (!$this->model_number){
            return false;
        }
        $sql = " where model_number = :model_number and active != :active ";

        $sql_data = array(
            ":model_number" => $this->model_number,
            ":active" => 2,
        );

        /// editable is true model_number will be with not self item id
        if ($this->item_id){
            $sql .= " and item_id != :item_id";
            $sql_data[":item_id"] = $this->item_id;
        }

        return $this->assistant->crud->retriever("items","id",$sql,$sql_data,false);

    }
    public function is_barcode_exist(){
        if (!$this->barcode){
            return false;
        }
        $sql = " where barcode = :barcode and active != :active ";

        $sql_data = array(
            ":barcode" => $this->barcode,
            ":active" => 2,
        );

        /// editable is true barcode will be with not self item id
        if ($this->item_id){
            $sql .= " and item_id != :item_id";
            $sql_data[":item_id"] = $this->item_id;
        }

        return $this->assistant->crud->retriever("items","id",$sql,$sql_data,false);

    }
    

    public function form_data_collection(){

        $this->active = 0;
        $this->active = $_REQUEST['active'] ?? $this->active;
        $this->promotion_start_time = $_REQUEST['promotion_start_time'] ?? $this->promotion_start_time;
        $this->promotion_end_time = $_REQUEST['promotion_end_time'] ?? $this->promotion_end_time;
        $this->promotion_status = 0;
        $this->promotion_status = $_REQUEST['promotion_status'] ?? $this->promotion_status;
        $this->promotion_category = $_REQUEST['promotion_category'] ?? $this->promotion_category;
        $this->name = $_REQUEST['item_name'] ?? $this->name;
        $this->category_id = $_REQUEST['category_id'] ?? $this->category_id;
        $this->country_of_origin = $_REQUEST['country_of_origin'] ?? $this->country_of_origin;
        $this->rack_ids = $_REQUEST['rack_id'] ?? $this->rack_ids;
        $this->part_number_ids = $_REQUEST['part_number_id'] ?? $this->part_number_ids;
        $this->size_ids = $_REQUEST['sizes'] ?? $this->size_ids;
        $this->inventory_type_ids = $_REQUEST['inventory_types'] ?? $this->inventory_type_ids;
        $this->group_id = $_REQUEST['group_id'] ?? $this->group_id;
        $this->brand_id = $_REQUEST['brand'] ?? $this->brand_id;
        $this->model_number = $_REQUEST['model_number'] ?? $this->model_number;
        $this->style = $_REQUEST['style'] ?? $this->style;
        $this->bangla_item_name = $_REQUEST['bangla_item_name'] ?? $this->bangla_item_name;
        $this->vat_amount = $_REQUEST['vat'] ?? $this->vat_amount;
        $this->vat_type = $_REQUEST['vat_type'] ?? $this->vat_type;
        $this->selling_price = $_REQUEST['selling_price'] ?? $this->selling_price;
        $this->purchase_price = $_REQUEST['purchase_price'] ?? $this->purchase_price;
        $this->offer_price = $_REQUEST['offer_price'] ?? $this->offer_price;
        $this->unit_name = $_REQUEST['item_unit'] ?? $this->unit_name;
        $this->code = $_REQUEST['code'] ?? $this->code;
        $this->barcode = $_REQUEST['barcode'] ?? $this->barcode;
        $this->notification_switch = 0;
        $this->notification_switch = $_REQUEST['notification_switch'] ?? $this->notification_switch;
        $this->notification_amount = $_REQUEST['notification_amount'] ?? $this->notification_amount;

        $this->assignable_branches = $_REQUEST['permission_branches'] ?? $this->assignable_branches;

        if ($this->assignable_branches){
            if ($this->assignable_branches[0] == 'all'){
                $branch_instance = new Branch($this->assistant->crud->connection);
                $branches = $branch_instance->all_type_branches()->data;
                $this->assignable_branches = array();
                foreach ($branches as $branch){
                    $this->assignable_branches[] = $branch['branch_id'];
                }
            }

        }

        $this->time = $this->assistant->time->current_time_stamp();

        return true;
    }
    public function save_images(){
        $debugger = new Debugger();
        $file_instance = new FileAction();

        $default_image_switch = 1;
        if ($this->item_id){
            $default_image_switch = 0;
        }

        //upload logo image
        $upload_image = $file_instance->image_uploader("logo","item image",$default_image_switch ? 'item' : '');
        if ($upload_image->status){
            $upload_data = $upload_image->data;
            $this->image = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_image);
        }


        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }
    public function delete($item_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($item_id){
                $this->assistant->crud->connection = $transaction->connection;

                $this->assistant->crud->modifier("items","where item_id = :item_id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":item_id" => $item_id
                    )
                ));
                $transaction->status = 1;


            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
            $debugger->add_message("Delete successful");
        }
        return $debugger;
    }
}
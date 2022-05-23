<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 1:28 PM
 */

class ManufactureTemplate
{
    public $model;
    public $assistant;

    use \App\ManufactureTemplate\Model\ManufactureTemplateTrait;

    public $table_name = "manufacture_templates";

    public $finish_goods = array();
    public $raw_materials = array();
    public $pipeline_items = array();


    public $settings;
    public $template_row_id = 0;

    public function __construct($connection = null)
    {
        $this->model = new App\ManufactureTemplate\Model\ManufactureTemplate();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();

    }

    public function update_properties($id,$items=false){
        $columns = $this->assistant->crud->columns_by_model(new \App\ManufactureTemplate\Model\ManufactureTemplateView());
        $sql = "
        where manufacture_templates.id = :id";
        $data = array(
            ":id" => $id,
        );

        $result = $this->assistant->crud->retriever("manufacture_templates",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($items){
            $this->raw_materials = (new ManufactureTemplateRawMaterialItem($this->assistant->crud->connection))->get_manufacture_template_raw_materials($this->id);
            $this->finish_goods = (new ManufactureTemplateFinishGoodsItem($this->assistant->crud->connection))->get_manufacture_template_finish_goods($this->id);
            $this->pipeline_items = (new ManufactureTemplatePipeLineItem($this->assistant->crud->connection))->get_manufacture_template_pipeline_items($this->id);

            foreach ($this->raw_materials as $index => $item){
                $this->raw_materials[$index]['quantity'] = $this->assistant->number->amount($item['quantity']);
            }
            foreach ($this->finish_goods as $index => $item){
                $this->finish_goods[$index]['quantity'] = $this->assistant->number->amount($item['quantity']);
            }
            foreach ($this->pipeline_items as $index => $item){
                $this->pipeline_items[$index]['quantity'] = $this->assistant->number->amount($item['quantity']);
            }

        }
        $this->template_row_id = $id;

        return true;

    }

    public function get_template(){
      return $this->assistant->crud->object_vars_by_model(new \App\ManufactureTemplate\Model\ManufactureTemplatePropertyView(),$this);

    }

    public function estimate_templates($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $search_keyword = trim($search_keyword);

        $sql = " 
         where manufacture_templates.active = :active and 
        (
        manufacture_templates.job_title like :job_title or 
        manufacture_templates.template_id like :template_id 
        ) 
        ";


        $sql_data = array(
            ":active" => 1,
            ":job_title" => "%".$search_keyword."%",
            ":template_id" => "%".$search_keyword."%",
        );

        $sql .= " limit $skip,$limit ";

        $columns = $this->assistant->crud->columns_by_model(new \App\ManufactureTemplate\Model\ManufactureTemplateSelectizeView());
        $debugger->data = $this->assistant->crud->retriever("manufacture_templates",$columns,$sql,$sql_data,true);
        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", 1);
        return $debugger;
    }

    public function template_data($template_row_id){
        $debugger = new Debugger();

        $debugger->data = array(
            "finish_goods" => (new ManufactureTemplateFinishGoodsItem($this->assistant->crud->connection))->get_manufacture_template_finish_goods_by_branch($template_row_id,$this->assistant->client->logged_branch_id()),
            "raw_materials" => (new ManufactureTemplateRawMaterialItem($this->assistant->crud->connection))->get_manufacture_template_raw_materials_by_branch($template_row_id,$this->assistant->client->logged_branch_id()),
            "pipeline_items" => (new ManufactureTemplatePipeLineItem($this->assistant->crud->connection))->get_manufacture_template_pipeline_items_by_branch($template_row_id,$this->assistant->client->logged_branch_id()),
        );

        foreach ($debugger->data['finish_goods'] as $index => $item){
            $debugger->data['finish_goods'][$index]['quantity'] = $this->assistant->number->amount($item['quantity']);
            $debugger->data['finish_goods'][$index]['rate'] = $this->assistant->number->amount($item['rate']);
        }
        foreach ($debugger->data['raw_materials'] as $index => $item){
            $debugger->data['raw_materials'][$index]['quantity'] = $this->assistant->number->amount($item['quantity']);
            $debugger->data['raw_materials'][$index]['rate'] = $this->assistant->number->amount($item['rate']);
        }
        foreach ($debugger->data['pipeline_items'] as $index => $item){
            $debugger->data['pipeline_items'][$index]['quantity'] = $this->assistant->number->amount($item['quantity']);
            $debugger->data['pipeline_items'][$index]['rate'] = $this->assistant->number->amount($item['rate']);
        }


        $debugger->status = 1;
        return $debugger;
    }

    public function data_table_format_list($requirement=array()){
        $debugger = new Debugger();
        $data_table = new DataTable("manufacture_templates");
        try{
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        $columns = $this->assistant->crud->columns_by_model(new \App\ManufactureTemplate\Model\ManufactureTemplateView());

        $sql = "  where  manufacture_templates.active != :delete and $data_table->like_sql 
         $data_table->order_sql
         ";
        $data = array(
            ":delete" => 2,
        );
        $data = array_merge($data,$data_table->sql_bind_data);
        $debugger->data = $data_table->get_formatted_data($sql,$data,$columns);
        $debugger->status = 1;
        return $debugger;

    }


    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            "template_id" => "required",
            "template_name" => "required",
            //// raw materials items
            'raw_material_item_id' => 'array|required',
            "raw_material_item_id.*" => "required",
            "raw_material_quantity" => "array",
            "raw_material_quantity.*" => "required|numeric|positive_number",

            "raw_material_item_unit" => "array",
            "raw_material_item_unit.*" => "required",

            "raw_material_item_size" => "array",
            "raw_material_item_size.*" => "required",

            //// finish goods items
            'finish_goods_item_id' => 'array|required',
            "finish_goods_item_id.*" => "required",
            "finish_goods_quantity" => "array",
            "finish_goods_quantity.*" => "required|numeric|positive_number",

            "finish_goods_item_unit" => "array",
            "finish_goods_item_unit.*" => "required",

            "finish_goods_item_size" => "array",
            "finish_goods_item_size.*" => "required",


            
        ];

        if (!$this->settings->item_additional_fields['size']){
            unset($rules['raw_material_item_size']);
            unset($rules['raw_material_item_size.*']);
            unset($rules['finish_goods_item_size']);
            unset($rules['finish_goods_item_size.*']);

        }

        $validation = $validation_instance->validate($rules,array(
            "template_name" => "Job title is required"
        ));
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }


    public function form_item_data_collection(){

        $finish_goods_item_ids = $_REQUEST['finish_goods_item_id'] ?? array();
        $finish_goods_item_quantities = $_REQUEST['finish_goods_quantity'] ?? array();
        $finish_goods_item_units = $_REQUEST['finish_goods_item_unit'] ?? array();
        $finish_goods_item_sizes = $_REQUEST['finish_goods_item_size'] ?? array();

        $raw_materials_item_ids = $_REQUEST['raw_material_item_id'] ?? array();
        $raw_materials_item_quantities = $_REQUEST['raw_material_quantity'] ?? array();
        $raw_materials_item_units = $_REQUEST['raw_material_item_unit'] ?? array();
        $raw_materials_item_sizes = $_REQUEST['raw_material_item_size'] ?? array();
        
        $pipeline_item_ids = $_REQUEST['pipeline_item_id'] ?? array();
        $pipeline_item_quantities = $_REQUEST['pipeline_item_quantity'] ?? array();
        $pipeline_item_units = $_REQUEST['pipeline_item_unit'] ?? array();
        $pipeline_item_sizes = $_REQUEST['pipeline_item_size'] ?? array();
        
        

        foreach ($finish_goods_item_ids as $index => $item_id){
            $item = array(
                "item_id" => $item_id,
                "quantity" => $finish_goods_item_quantities[$index],
                "unit_id" => $finish_goods_item_units[$index],
                "size_id" => $finish_goods_item_sizes[$index] ?? 0,
            );
            if ($item['item_id'] and $item['quantity'] and $item['unit_id'] ){
                $this->finish_goods[] = $item;
            }

        }

        foreach ($raw_materials_item_ids as $index => $item_id){
            $item = array(
                "item_id" => $item_id,
                "quantity" => $raw_materials_item_quantities[$index],
                "unit_id" => $raw_materials_item_units[$index],
                "size_id" => $raw_materials_item_sizes[$index] ?? 0,
            );
            if ($item['item_id'] and $item['quantity'] and $item['unit_id']) {
                $this->raw_materials[] = $item;
            }
        }

        foreach ($pipeline_item_ids as $index => $item_id){
            $item = array(
                "item_id" => $item_id,
                "quantity" => $pipeline_item_quantities[$index],
                "unit_id" => $pipeline_item_units[$index],
                "size_id" => $pipeline_item_sizes[$index] ?? 0,
            );
            if ($item['item_id'] and $item['quantity'] and $item['unit_id']) {
                $this->pipeline_items[] = $item;
            }
        }


    }


    public function form_data_collection(){

        $this->job_title = $_REQUEST['template_name'] ?? $this->job_title;
        $this->template_id = $_REQUEST['template_id'] ?? $this->template_id;
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 0;
        $this->active = $_REQUEST['active'] ?? $this->active;


        return true;
    }

    public function save_items(){

        $finish_goods_item_instance = new ManufactureTemplateFinishGoodsItem($this->assistant->crud->connection);
        $raw_materials_item_instance = new ManufactureTemplateRawMaterialItem($this->assistant->crud->connection);
        $pipeline_items_instance = new ManufactureTemplatePipeLineItem($this->assistant->crud->connection);
        foreach ($this->finish_goods as $item){
            $finish_goods_item_instance->item_id = $item['item_id'];
            $finish_goods_item_instance->quantity = $item['quantity'];
            $finish_goods_item_instance->unit_id = $item['unit_id'];
            $finish_goods_item_instance->size_id = $item['size_id'];
            $finish_goods_item_instance->active = 1;
            $finish_goods_item_instance->template_row_id = $this->template_row_id;

            $finish_goods_item_instance->create();
        }

        foreach ($this->raw_materials as $item){
            $raw_materials_item_instance->item_id = $item['item_id'];
            $raw_materials_item_instance->quantity = $item['quantity'];
            $raw_materials_item_instance->unit_id = $item['unit_id'];
            $raw_materials_item_instance->size_id = $item['size_id'];
            $raw_materials_item_instance->active = 1;
            $raw_materials_item_instance->template_row_id = $this->template_row_id;

            $raw_materials_item_instance->create();
        }

        foreach ($this->pipeline_items as $item){
            $pipeline_items_instance->item_id = $item['item_id'];
            $pipeline_items_instance->quantity = $item['quantity'];
            $pipeline_items_instance->unit_id = $item['unit_id'];
            $pipeline_items_instance->size_id = $item['size_id'];
            $pipeline_items_instance->active = 1;
            $pipeline_items_instance->template_row_id = $this->template_row_id;

            $pipeline_items_instance->create();
        }
        

        return true;
    }


    public function remove_before_items(){
        $raw_materials_instance = new ManufactureTemplateRawMaterialItem($this->assistant->crud->connection);
        $raw_materials_instance->remove_manufacture_template_raw_materials($this->template_row_id);
        $pipeline_items_instance = new ManufactureTemplatePipeLineItem($this->assistant->crud->connection);
        $pipeline_items_instance->remove_manufacture_template_pipeline_items($this->template_row_id);

        $finish_goods_instance = new ManufactureTemplateFinishGoodsItem($this->assistant->crud->connection);
        return $finish_goods_instance->remove_manufacture_template_finish_goods($this->template_row_id);

    }

    public function create(){
        //save
        $this->assistant->crud->creator("manufacture_templates",$this->assistant->crud->prepare_insert_data($this->model,$this));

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
            $this->form_item_data_collection();

            if($this->is_template_id_exist()){
                $debugger_instance->add_message('Template id exist');
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                /// save invoice draft information
                $this->create();
                $this->template_row_id = $this->assistant->crud->last_insert_id();

                //save items
                $this->save_items();

                $debugger_instance->add_property("template_row_id",$this->template_row_id);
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
            $this->update_properties($_REQUEST['id'] ?? $this->id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();
            $this->form_item_data_collection();

            if($this->is_template_id_exist()){
                $debugger_instance->add_message('Template id exist');
            }


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                //update template
                $sql = "where id = :id ";
                $this->assistant->crud->modifier("manufacture_templates",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":id" => $this->id
                    )
                ));

                ///remove before raw material,finish goods
                $this->remove_before_items();

                //save items
                $this->save_items();

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('Manufacture Template updated');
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

    public function is_template_id_exist(){
        if (!$this->template_id){
            return false;
        }
        $sql = " where template_id = :template_id and active != :active ";

        $sql_data = array(
            ":template_id" => $this->template_id,
            ":active" => 2,
        );

        /// editable is true code will be with not self item id
        if ($this->id){
            $sql .= " and id != :id";
            $sql_data[":id"] = $this->id;
        }
        return $this->assistant->crud->retriever("manufacture_templates","id",$sql,$sql_data,false);

    }

    public function delete($id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($id){
                $this->assistant->crud->connection = $transaction->connection;

                $this->assistant->crud->modifier("manufacture_templates","where id = :id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":id" => $id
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
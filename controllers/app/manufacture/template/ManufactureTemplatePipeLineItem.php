<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 9:39 AM
 */

class ManufactureTemplatePipeLineItem
{
    public $model;
    public $assistant;

    use \App\ManufactureTemplatePipeLineItem\Model\ManufactureTemplatePipeLineItemTrait;
    public function __construct($connection = null)
    {
        $this->model = new App\ManufactureTemplatePipeLineItem\Model\ManufactureTemplatePipeLineItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("manufacture_template_pipeline_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_manufacture_template_pipeline_items($template_row_id){
        $columns = $this->assistant->crud->columns_by_model(new App\ManufactureTemplatePipeLineItem\Model\ManufactureTemplatePipeLineItemView());
        $sql = " left join items on items.item_id = manufacture_template_pipeline_items.item_id 
        left join item_sizes on item_sizes.size_id = manufacture_template_pipeline_items.size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        left join item_units on item_units.id = manufacture_template_pipeline_items.unit_id 
        where manufacture_template_pipeline_items.template_row_id = :template_row_id";
        $data = array(
            ":template_row_id" => $template_row_id,
        );

        return $this->assistant->crud->retriever("manufacture_template_pipeline_items",$columns,$sql,$data,true);

    }
    
    public function get_manufacture_template_pipeline_items_by_branch($template_row_id,$branch_id){
        $columns = $this->assistant->crud->columns_by_model(new App\ManufactureTemplatePipeLineItem\Model\ManufactureTemplatePipeLineItemBranchItemView());
        $sql = " left join branch_items on branch_items.item_id = manufacture_template_pipeline_items.item_id 
        left join branch_item_sizes on  branch_item_sizes.branch_item_id = branch_items.branch_item_id and branch_item_sizes.item_size_id = manufacture_template_pipeline_items.size_id 
        left join items on manufacture_template_pipeline_items.item_id = items.item_id 
        
        where manufacture_template_pipeline_items.template_row_id = :template_row_id and branch_items.branch_id = :branch_id";
        $data = array(
            ":template_row_id" => $template_row_id,
            ":branch_id" => $branch_id,
        );

        return $this->assistant->crud->retriever("manufacture_template_pipeline_items",$columns,$sql,$data,true);

    }

    public function remove_manufacture_template_pipeline_items($template_row_id){
        return $this->assistant->crud->deleter("manufacture_template_pipeline_items","where template_row_id = :template_row_id",array(
            ":template_row_id" => $template_row_id
        ));
    }

}
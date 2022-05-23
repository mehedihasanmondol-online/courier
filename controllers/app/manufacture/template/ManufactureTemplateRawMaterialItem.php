<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 9:39 AM
 */

class ManufactureTemplateRawMaterialItem
{
    public $model;
    public $assistant;

    use \App\ManufactureTemplateRawMaterial\Model\ManufactureTemplateRawMaterialTrait;
    public function __construct($connection = null)
    {
        $this->model = new App\ManufactureTemplateRawMaterial\Model\ManufactureTemplateRawMaterial();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("manufacture_template_raw_materials",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_manufacture_template_raw_materials($template_row_id){
        $columns = $this->assistant->crud->columns_by_model(new App\ManufactureTemplateRawMaterial\Model\ManufactureTemplateRawMaterialView());
        $sql = " left join items on items.item_id = manufacture_template_raw_materials.item_id 
        left join item_sizes on item_sizes.size_id = manufacture_template_raw_materials.size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        left join item_units on item_units.id = manufacture_template_raw_materials.unit_id 
        where manufacture_template_raw_materials.template_row_id = :template_row_id";
        $data = array(
            ":template_row_id" => $template_row_id,
        );

        return $this->assistant->crud->retriever("manufacture_template_raw_materials",$columns,$sql,$data,true);

    }
    
    public function get_manufacture_template_raw_materials_by_branch($template_row_id,$branch_id){
        $columns = $this->assistant->crud->columns_by_model(new App\ManufactureTemplateRawMaterial\Model\ManufactureTemplateRawMaterialBranchItemView());
        $sql = " left join branch_items on branch_items.item_id = manufacture_template_raw_materials.item_id 
        left join branch_item_sizes on  branch_item_sizes.branch_item_id = branch_items.branch_item_id and branch_item_sizes.item_size_id = manufacture_template_raw_materials.size_id 
        left join items on manufacture_template_raw_materials.item_id = items.item_id 
        
        where manufacture_template_raw_materials.template_row_id = :template_row_id and branch_items.branch_id = :branch_id";
        $data = array(
            ":template_row_id" => $template_row_id,
            ":branch_id" => $branch_id,
        );

        return $this->assistant->crud->retriever("manufacture_template_raw_materials",$columns,$sql,$data,true);

    }

    public function remove_manufacture_template_raw_materials($template_row_id){
        return $this->assistant->crud->deleter("manufacture_template_raw_materials","where template_row_id = :template_row_id",array(
            ":template_row_id" => $template_row_id
        ));
    }

}
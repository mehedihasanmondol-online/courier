<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/13/2021
 * Time: 9:54 PM
 */

class RawToPipeLine extends RawToFinishGoods
{
    public function __construct($connection = null)
    {
       parent::__construct($connection);
       $this->table_name = "manufacture_raw_to_pipelines";
       $this->new_item_table_name = "manufacture_raw_to_pipeline_items";
       $this->material_item_table_name = "manufacture_raw_to_pipeline_material_items";
       $this->document_type_option_id = 40;
    }

}
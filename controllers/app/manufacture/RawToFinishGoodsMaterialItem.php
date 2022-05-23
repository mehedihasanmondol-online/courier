<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/13/2021
 * Time: 9:52 PM
 */

class RawToFinishGoodsMaterialItem extends RawToFinishGoodsItem
{
    public function __construct($connection = null,$table_name="")
    {
        parent::__construct($connection,$table_name="");
        $this->table_name = "manufacture_raw_to_finish_goods_material_items";
        if ($table_name){
            $this->table_name = $table_name;
        }


    }


}
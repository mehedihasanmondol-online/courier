<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 3/21/2022
 * Time: 10:08 AM
 */

class ItemStockType
{
    public $types = array();

    public function __construct()
    {
        $this->types = array(
            array(
                "additional_field_key" => "size",
                "amount_key" => "stock",
                "data_list_key" => "sizes",
                "column_name" => "branch_item_size_id",
                "name_column" => "size",
                "table_name" => "branch_item_sizes",
            ),
            array(
                "additional_field_key" => "inventory_type",
                "amount_key" => "stock",
                "data_list_key" => "inventory_types",
                "column_name" => "branch_item_inventory_type_id",
                "name_column" => "inventory_type",
                "table_name" => "branch_item_inventory_types",
            ),
            
        );
    }

    public function validation($setting_instance,$stock_wise_data,$stock_item,$stock_ids,$flat_quantity,$stock_out_warning=true){
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();
        if (!$setting_instance){
            $setting_instance = new Setting();
        }

        $message = "Stock out of ".$stock_item['name'];
        $out_warning = 0;

        $data = array();

        if ($setting_instance->stock_additional_filed_switch($setting_instance->item_additional_fields,$this->types)){
            if ($setting_instance->item_additional_fields['size'] and $setting_instance->is_manufacture_switch_on()){
                $size_info = $array_instance->query_in_array($stock_wise_data['sizes'],array(
                    "branch_item_size_id" => $stock_ids['branch_item_size_id']
                ));
                if (!$size_info){
                    throw new Exception("Size not assigned");
                }

                $inventory_type_info = $array_instance->query_in_array($stock_wise_data['inventory_types'],array(
                    "branch_item_inventory_type_id" => $stock_ids['branch_item_inventory_type_id']
                ));
                if (!$inventory_type_info){
                    throw new Exception("Inventory type not assigned");
                }

                $combined_stock = $array_instance->query_in_array($stock_wise_data['combined_stocks'],array(
                    "size_id" => $size_info['item_size_id'],
                    "inventory_type_id" => $inventory_type_info['item_inventory_type_id'],
                ));


                if (!$combined_stock){
                    throw new Exception("Combined stock not assigned");
                }

                $message .= " - ".$size_info['size']." - ".$inventory_type_info['inventory_type'];
                if ($combined_stock['stock'] < $flat_quantity){
                    $out_warning = 1;
                }

                $data['size'] = $size_info['size'];
                $data['inventory_type'] = $inventory_type_info['inventory_type'];
                $data['combined_stock_id'] = $combined_stock['combined_stock_id'];


            }
            else{
                foreach ($this->types as $stock_type_item){
                    if ($setting_instance->item_additional_fields[$stock_type_item['additional_field_key']]){
                        $stocks = $stock_wise_data[$stock_type_item['data_list_key']];

                        $filter_array = array(
                            $stock_type_item['column_name'] => $stock_ids[$stock_type_item['column_name']]
                        );

                        $expected_stock = $array_instance->query_in_array($stocks,$filter_array);
                        if (!$expected_stock){
                            throw new Exception($string_instance->readable_text($stock_type_item['name_column'])." not assigned");
                        }
                        $stock_amount = $expected_stock['stock'] ?? 0;

                        $message .= " - ".$expected_stock[$stock_type_item['name_column']];
                        if ($stock_amount < $flat_quantity){
                            $out_warning = 1;
                        }

                        $data[$stock_type_item['name_column']] = $expected_stock[$stock_type_item['name_column']];

                    }

                }
            }


        }
        else{
            if ($stock_item['stock'] < $flat_quantity){
                $out_warning = 1;
            }
        }

        if ($out_warning and $stock_out_warning){
            throw new Exception($message);
        }

        return $data;
    }
}
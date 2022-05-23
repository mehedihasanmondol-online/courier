<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/31/2022
 * Time: 2:43 PM
 */

trait DocumentDuplicateItemRemover
{
    public function duplication_remove_of_request_items(){
        $array_instance = new ArrayAction();

        /// item duplication কত বার হয়েছে তা বের করে নিয়ে duplication item সবগুলির  quantity যোগ করে unique item এর  quantity update করে দিতে হবে।
        $data_list = array();

        foreach ($_REQUEST['branch_item_id'] as $index => $branch_item_id){
            $item_quantities = $_REQUEST['quantity'] ?? array();
            $item_units = $_REQUEST['item_unit'] ?? array();
            $item_rates = $_REQUEST['rate'] ?? array();
            $item_sizes = $_REQUEST['item_size'] ?? array();
            $item_inventory_types = $_REQUEST['item_inventory_type'] ?? array();


            $item = array(
                "branch_item_id" => $branch_item_id,
                "quantity" => $item_quantities[$index],
                "item_unit" => $item_units[$index],
                "rate" => $item_rates[$index],
                "item_size" => $item_sizes[$index] ?? '',
                "item_inventory_type" => $item_inventory_types[$index] ?? '',

            );

            $search = $array_instance->query_in_array($data_list,array(
                "branch_item_id" => $item['branch_item_id'],
                "item_unit" => $item['item_unit'],
                "item_size" => $item['item_size'],
                "item_inventory_type" => $item['item_inventory_type'],
            ));
            if (!$search){
                $data_list[] = $item;
            }
        }


        $_REQUEST['branch_item_id'] = array();
        $_REQUEST['quantity'] = array();
        $_REQUEST['item_unit'] = array();
        $_REQUEST['rate'] = array();
        $_REQUEST['item_size'] = array();
        $_REQUEST['item_inventory_type'] = array();

        foreach ($data_list as $index => $item){
            foreach ($item as $key => $value){
                $_REQUEST[$key][$index] = $value;
            }
        }

        return true;
    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/31/2021
 * Time: 7:46 PM
 */

class ImportItem
{
    public $assistant;

    public $file = "";
    public $items = array();

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'file' => 'required|uploaded_file:0,100M,xlsx'
        ];
        $rules = array_merge($rules,$update_rules);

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

    public function form_data_collection(){
        $this->file = $_FILES['file']['tmp_name'];
        return true;
    }

    public function file_parse(){
        $xlsx = SimpleXLSX::parse($this->file);
        if ($xlsx){
            $rows = $xlsx->rows();

            // first row as columns names
            $first_row = $rows[0];
            $columns = array_flip($first_row);

            // delete first row
            unset($rows[0]);

            foreach ($rows as $row){
                $this->items[] = array(
                    "name" => $row[$columns['name']],
                    "model" => $row[$columns['model']],
                    "style" => $row[$columns['style']],
                    "sizes" => $row[$columns['sizes']],
                    "unit" => $row[$columns['unit']],
                    "inventory_types" => $row[$columns['inventory_types']],
                    "selling_price" => $row[$columns['selling_price']],
                    "purchase_price" => $row[$columns['purchase_price']],
                    "vat" => $row[$columns['vat']],
                    "racks" => $row[$columns['racks']],
                    "part_numbers" => $row[$columns['part_numbers']],
                    "group" => $row[$columns['group']],
                    "brand" => $row[$columns['brand']],
                    "category" => $row[$columns['category']],
                    "code" => $row[$columns['code']],
                    "country_of_origin" => $row[$columns['country_of_origin']],
                    "bangla_item_name" => $row[$columns['bangla_item_name']],
                    "barcode" => $row[$columns['barcode']],
                    "active" => $row[$columns['active']],

                );

            }

        }

    }

    public function save_items(){
        $debugger = new Debugger();
        $item_instance = new Item($this->assistant->crud->connection);
        $tag_instance = new Tag($this->assistant->crud->connection);
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();

        try{
            foreach ($this->items as $index => $item){
                $_REQUEST['item_name'] = $item['name'];
                $_REQUEST['bangla_item_name'] = $item['bangla_item_name'];
                $vat_value = $item['vat'];

                $_REQUEST['vat'] = $this->assistant->number->number_from_text($vat_value);
                $_REQUEST['vat_type'] = $string_instance->string_from_text($vat_value) ? 'percent' :  'flat';
                $_REQUEST['active'] = $item['active'];
                $_REQUEST['notification_amount'] = 0;
                $_REQUEST['item_unit'] = $item['unit'];
                $_REQUEST['selling_price'] = $item['selling_price'];
                $_REQUEST['model_number'] = $item['model'];
                $_REQUEST['group_id'] = $item['group'];
                $_REQUEST['category_id'] = $item['category'];
                $_REQUEST['model_number'] = $item['model'];
                $_REQUEST['code'] = $item['code'];
                $_REQUEST['barcode'] = $item['barcode'];
                $_REQUEST['brand'] = $item['brand'];
                $_REQUEST['style'] = $item['style'];
                $_REQUEST['country_of_origin'] = $item['country_of_origin'];


                /// group tag id
                $tag_instance->update_properties_by_tag($item['group'],"item_group");
                $tag_instance->assign();
                $_REQUEST['group_id'] = $tag_instance->id;

                /// category tag id
                $tag_instance->update_properties_by_tag($item['category'],"item_category");
                $tag_instance->assign();
                $_REQUEST['category_id'] = $tag_instance->id;

                /// brand tag id
                $tag_instance->update_properties_by_tag($item['brand'],"item_brand");
                $tag_instance->assign();
                $_REQUEST['brand'] = $tag_instance->id;


                $_REQUEST['sizes'] = array();
                /// sizes tag
                foreach ($array_instance->remove_empty_elements(explode(",",$item['sizes'])) as $size){
                    $tag_instance->update_properties_by_tag($size,"item_size");
                    $tag_instance->assign();
                    $_REQUEST['sizes'][] = $tag_instance->id;
                }


                /// inventory_types tag
                foreach ($array_instance->remove_empty_elements(explode(",",$item['inventory_types'])) as $inventory_type){
                    $tag_instance->update_properties_by_tag($inventory_type,"item_inventory_type");
                    $tag_instance->assign();
                    $_REQUEST['inventory_types'][] = $tag_instance->id;
                }

                /// item_part_number tag
                foreach ($array_instance->remove_empty_elements(explode(",",$item['part_numbers'])) as $tag_text){
                    $tag_instance->update_properties_by_tag($tag_text,"item_part_number");
                    $tag_instance->assign();
                    $_REQUEST['part_number_id'][] = $tag_instance->id;
                }

                /// rack tag
                foreach ($array_instance->remove_empty_elements(explode(",",$item['racks'])) as $tag_text){
                    $tag_instance->update_properties_by_tag($tag_text,"item_rack");
                    $tag_instance->assign();
                    $_REQUEST['rack_id'][] = $tag_instance->id;
                }






                $save_item = $item_instance->add();
                if (!$save_item->status){
                    $debugger->add_message('<span class="uk-text-bold">Issue found row number is '.($index + 2)).'</span>';
                    $debugger->merge_issues_from_other($save_item);
                }
            }
        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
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

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            $this->file_parse();

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $save = $this->save_items();
                if (!$save->status){
                    $debugger_instance->merge_issues_from_other($save);
                }

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('import done');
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
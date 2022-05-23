<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/20/2021
 * Time: 5:20 PM
 */

class ImportOpeningStock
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
            foreach ($xlsx->sheetNames() as $index => $sheetName){
                $rows = $xlsx->rows($index);

                // first row as columns names
                $first_row = $rows[0];
                $columns = array_flip($first_row);

                // delete first row
                unset($rows[0]);
                $this->items[$index] = array();

                foreach ($rows as $row){
                    $size_column = $columns['size_id'] ?? 500;
                    $inventory_type_column = $columns['inventory_type_id'] ?? 500;
                    $this->items[$index][] = array(
                        "quantity" => $row[$columns['quantity']],
                        "rate" => $row[$columns['rate']],
                        "branch_id" => $row[$columns['branch_id']],
                        "branch_item_id" => $row[$columns['branch_item_id']],
                        "size_id" => $row[$size_column] ?? 0,
                        "inventory_type_id" => $row[$inventory_type_column] ?? 0,
                        "item_id" => $row[$columns['item_id']],
                        "unit_id" => $row[$columns['unit_id']],
                        "sheet_name" => $sheetName,


                    );

                }
            }


        }

    }

    public function save_items(){

        $debugger = new Debugger();
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $date = date("Y-m-d");
        foreach ($this->items as $sheet_items){
            foreach ($sheet_items as $index => $item){
                $_REQUEST['item_unit'] = $item['unit_id'];
                $_REQUEST['item_id'] = $item['item_id'];
                $_REQUEST['branch_id'] = $item['branch_id'];
                $_REQUEST['price'] = $item['rate'];
                $_REQUEST['quantity'] = $item['quantity'];
                $_REQUEST['item_size'] = $item['size_id'];
                $_REQUEST['item_inventory_type'] = $item['inventory_type_id'];
                $_REQUEST['date'] = $date;

                $save_account = $branch_item_instance->stock_increment();
                if (!$save_account->status){
                    $debugger->add_message('<span class="uk-text-bold">'.$item['sheet_name'].' : Issue found row number is '.($index + 2)).'</span>';
                    $debugger->merge_issues_from_other($save_account);
                }
            }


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
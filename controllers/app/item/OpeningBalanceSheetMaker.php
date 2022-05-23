<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/20/2021
 * Time: 3:39 PM
 */

class OpeningBalanceSheetMaker extends BranchItem
{
    public $headers = array(
        "name" =>"string",
        "unit" => "string",
        "quantity" => "integer",
        "rate" => "integer",
        "branch_id" => "string",
        "item_id" => "string",
        "branch_item_id" => "string",
        "unit_id" => "string"
    );

    public function __construct($connection = null)
    {
        parent::__construct($connection);
        if($this->settings->item_additional_fields['size']){
            $this->headers['size'] = "string";
            $this->headers['size_id'] = "string";
        }

        if($this->manufacture){
            $this->headers['inventory_type'] = "string";
            $this->headers['inventory_type_id'] = "string";
        }



    }

    public function make_sheet(){

        $debugger = new Debugger();
        try{

            $wExcel = new Ellumilel\ExcelWriter();
            $wExcel->setTmpDir(PROJECT_ROOT."initializer/tmp");
            $wExcel->setAuthor('Digit.care');

            $branches = (new Branch($this->assistant->crud->connection))->all_type_branches()->data;
            foreach ($branches as $branch){
                $sheet_name = $branch['name']."_".$branch['type'];
                $items = $this->get_export_branch_items($branch['branch_id']);
                if ($items){
                    $wExcel->writeSheetHeader($sheet_name, $this->headers);

                    foreach ($items as $item){
                        $row = array();
                        foreach ($this->headers as $key => $value){
                            $row[] = $item[$key];
                        }
                        $wExcel->writeSheetRow($sheet_name, $row);

                    }
                }

            }

            $backup_url = PROJECT_ROOT.'initializer/items-opening-balance-importer.xlsx';
            if (!(new FileAction())->file_deleter($backup_url)){
                $debugger->add_error("Before file not deleted");
            }

            $wExcel->writeToFile($backup_url);


        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
        return $debugger;


    }

}
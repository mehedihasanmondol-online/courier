<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 4/20/2022
 * Time: 10:01 AM
 */

class ElementTransactionCogsValueFixer
{
    public $assistant;
    public $settings;

    public $document_base_stock_update_instance;

    public $stock_account_id = 0;


    public $limit = 100;


    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();

        $this->document_base_stock_update_instance = new DocumentBaseStockUpdate($this->assistant->crud->connection,'');

    }

    public function get_branches(){
        return $this->assistant->crud->retriever("branches",'branch_id','',array(),true);

    }

    public function get_stock_accounts($offset,$limit,$transaction_type="debit"){
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->stock_business_type_id);
        $stock_account = $accounts_mask_instance->get_mask_account_id("stock",$get_mask_list);
        $this->stock_account_id = $stock_account;


        $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\DocumentBaseStockGenerateView());
        $sql = " 
        where account_id = :account_id and transaction_method = :transaction_method and transaction_type = :transaction_type  and 
        advance_source_id = :advance_source_id limit $offset,$limit";
        $data = array(
            ":account_id" => $stock_account,
            ":transaction_method" => 'accural',
            ":advance_source_id" => '',
            ":transaction_type" => $transaction_type
        );

        return $this->assistant->crud->retriever("accounts",$columns,$sql,$data,true);


    }

    public function create_document_base_stocks(){
        $debugger = new Debugger();
        $document_base_stock_instance =  new DocumentBaseStock($this->assistant->crud->connection,'generated_document_base_stocks');

        $last_sl = 0;
        while (true){
            $continue = 1;

            new MysqlTransaction(function ($transaction) use (&$debugger, &$last_sl,&$continue, $document_base_stock_instance) {
                $offset = $last_sl;

                $accounts_entries = $this->get_stock_accounts($offset,$this->limit,"debit");
                foreach ($accounts_entries as $accounts_entry){
                    if ($accounts_entry['source_id']){
                        $document_base_stock_instance->branch_item_id = $accounts_entry['source_id'];
                        $document_base_stock_instance->rate = $accounts_entry['subjective_amount'];
                        $document_base_stock_instance->stock = abs($accounts_entry['amount']);
                        $document_base_stock_instance->document_id = $accounts_entry['document_id'];
                        $document_base_stock_instance->branch_id = $accounts_entry['branch_id'];
                        $document_base_stock_instance->active = 1;
                        $document_base_stock_instance->create();

                    }
                }

                if (!$accounts_entries) {
                    $continue = 0;
                } else {
                    $last_sl += $this->limit;
                }

                if (!$debugger->issue_found()){
                    $transaction->status = 1;
                }



            }, function ($transaction) use (&$debugger) { /// on error call back
                $debugger->add_error($transaction->error);
            }, $this->assistant->crud->connection);

            if ($debugger->issue_found()) {
                $continue = 0;
            }

            if (!$continue) {
                break;
            }

        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
        return $debugger;
    }

    public function update_cogs(){
        $debugger = new Debugger();
        $document_base_stock_instance =  new DocumentBaseStock($this->assistant->crud->connection,'generated_document_base_stocks');
        $document_element_transaction_instance = new DocumentElementTransaction($this->assistant->crud->connection);

        $last_sl = 0;
        $last_cogs_sl = 0;
        while (true){
            $continue = 1;

            new MysqlTransaction(function ($transaction) use (&$debugger, &$last_sl,&$continue, $document_base_stock_instance,$document_element_transaction_instance,&$last_cogs_sl) {
                $offset = $last_sl;

                $max_loop = 3;
                $item_per_line = 5;

                $accounts_entries = $this->get_stock_accounts($offset,$this->limit,"credit");
                foreach ($accounts_entries as $accounts_entry){
                    if ($accounts_entry['source_id']){
                        $expected_stock = $accounts_entry['amount'];
                        $loop = 0;
                        $offset = 0;
                        $limit = $item_per_line;
                        $total_filtered_stock = 0;
                        $purchase_price = 0;

                        $stocks = array();

                        while(true){
                            $filter = $document_base_stock_instance->get_expected_stock($accounts_entry['source_id'],$offset,$limit);
                            $loop++;
                            foreach ($filter as $item){
                                $total_filtered_stock += $item['stock'];
                            }
                            $stocks = array_merge($stocks,$filter);

                            if ($total_filtered_stock >= $expected_stock){
                                break;
                            }
                            if ($loop >= $max_loop){
                                break;
                            }
                        }
                        if ($total_filtered_stock < $expected_stock){
                            $debugger->add_error("Document base stock not matched");
                        }
                        else{
                            $update_stock_entries = array();
                            foreach ($stocks as $stock){
                                if ($stock['stock'] >= $expected_stock){
                                    $purchase_price += $stock['rate'] * $expected_stock;

                                    $update_stock_entries[] = array(
                                        "id" => $stock['id'],
                                        "amount" => $expected_stock
                                    );

                                    $expected_stock = 0;

                                }
                                else{
                                    $purchase_price += $stock['rate'] * $stock['stock'];

                                    $update_stock_entries[] = array(
                                        "id" => $stock['id'],
                                        "amount" => $stock['stock']
                                    );

                                    $expected_stock = $expected_stock - $stock['stock'];
                                }
                                if ($expected_stock == 0){
                                    break;
                                }
                            }
                            foreach ($update_stock_entries as $item){
                                $this->assistant->crud->modifier('generated_document_base_stocks',"stock = stock - :amount where id = :id",$item);
                            }
                        }

                        //// update subjective amount of credit entries
                        $sql = "where branch_id = :branch_id and source = :source_id and document_id = :document_id
                         and document_element_id = :document_element_id  and amount = :amount  and business_category_type = :business_category_type ";
                        $this->assistant->crud->modifier("document_element_transactions",$sql,array(
                            "updates" => array(
                                "subjective_amount" => $purchase_price
                            ),
                            "condition_data" => array(
                                ":branch_id" => $accounts_entry['branch_id'],
                                ":source_id" => $accounts_entry['source_id'],
                                ":document_id" => $accounts_entry['document_id'],
                                ":document_element_id" => $accounts_entry['document_element_id'],
                                ":amount" => $accounts_entry['amount'],
                                ":business_category_type" => 'stock',
                            )
                        ));

                        /// update cost of goods sold
                        $document_element_transaction_instance->set_cogs_last_transaction($last_cogs_sl);
                        if ($document_element_transaction_instance->assigned){
                            $sql = "where id = :id ";
                            $this->assistant->crud->modifier("document_element_transactions",$sql,array(
                                "updates" => array(
                                    "amount" => $purchase_price
                                ),
                                "condition_data" => array(
                                    ":id" => $document_element_transaction_instance->id,
                                )
                            ));
                            $last_cogs_sl++;
                        }
                        else{
                            $debugger->add_error('Last cogs not found');
                        }


                    }
                }

                if (!$accounts_entries) {
                    $continue = 0;
                } else {
                    $last_sl += $this->limit;
                }

                if (!$debugger->issue_found()){
                    $transaction->status = 1;
                }



            }, function ($transaction) use (&$debugger) { /// on error call back
                $debugger->add_error($transaction->error);
            }, $this->assistant->crud->connection);

            if ($debugger->issue_found()) {
                $continue = 0;
            }

            if (!$continue) {
                break;
            }

        }

        $debugger->add_property('last_cogs_sl',$last_cogs_sl);


        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
        return $debugger;
    }


    public function clear_before_data(){
        $truncate_tables = array();
        $clear_tables = array("generated_document_base_stocks");
        foreach ($clear_tables as $table_name){
            $truncate_tables[] = "TRUNCATE `".$table_name."`";
        }
        $truncate_sql = join(";",$truncate_tables);

        $this->assistant->crud->connection->exec($truncate_sql);
    }

    public function execute(){
        $debugger = new Debugger();
        $file_execution_status_instance = new FileExecutionStatus($this->assistant->crud->connection);


        try{
            $this->clear_before_data();
            $create_stock = $this->create_document_base_stocks();
            if (!$create_stock->status){
                $debugger->merge_issues_from_other($create_stock);
            }

            $update_cogs = $this->update_cogs();
            if (!$update_cogs->status){
                $debugger->merge_issues_from_other($update_cogs);
            }
            else{
                $debugger->add_property('last_cogs_sl',$update_cogs->last_cogs_sl);
            }

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        if (!$debugger->issue_found()){
            $debugger->status = 1;
            $debugger->add_message('Element transaction Cogs value fix done');

            //// if file execution done then create status for confirmation
            $file_execution_status_instance->type = "element_transaction_cogs_value_fix";
            $file_execution_status_instance->time =  $this->assistant->time->current_time_stamp();
            $file_execution_status_instance->response =  json_encode($debugger->conclusion());
            $file_execution_status_instance->create();
        }

        return $debugger;
    }
}
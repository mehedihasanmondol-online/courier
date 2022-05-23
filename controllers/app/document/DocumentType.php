<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 7:48 PM
 */
use ArrayQuery\QueryBuilder;
class DocumentType
{

    public $document_types = array();
    public $document_type_options = array();
    public $document_elements = array();

    public $assistant;

    public function __construct($connection=null,$by_settings=false)
    {
        $this->assistant = new CommonAssistant($connection);

        //// financial business type এ stock document element লাগবেনা।
        /// stock business type এ stock document element লাগবে। তাই business type এর উপর ভিত্তি করে document element এর তথ্য দিতে হবে।


        $business_type_id = $_REQUEST['business_type_id'] ?? null;

        $_SESSION['document_elements_type'] = "financial";

        if ($business_type_id){
            $business_type_instance = new BusinessType();
            $business_type_instance->update_properties($business_type_id);
            if ($business_type_instance->stock_category){
                $_SESSION['document_elements_type'] = "stock";
            }
            else{
                $_SESSION['document_elements_type'] = "financial";
            }
        }
        $this->document_types_setter($by_settings);

    }
    public function document_type_by_switch($option_switches,$document_meta){
        $array_instance = new ArrayAction();
        $options = array();

        foreach ($option_switches as $option => $value){
            if ($value){
                $filter = $array_instance->query_in_array($document_meta['options'],array("label" => $option));
                if ($filter){
                    $options[] = $filter;
                }
            }
        }

        $document_meta['options'] = $options;

        if ($options){
            return $document_meta;
        }
        else{
            return array();
        }
    }
    public function document_types_setter($by_settings=false){
        if ($by_settings){
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_required_document_property();
            foreach ($setting_instance->required_documents as $document_key => $value){
                if (array_keys($value)){
                    if ($document_key == "invoice"){
                        $document_type = $this->document_type_by_switch($value,(new InvoiceType())->get_meta());
                        if ($document_type){
                            $this->document_types[] = $document_type;
                        }
                    }
                    elseif ($document_key == "bill"){
                        $document_type = $this->document_type_by_switch($value,(new BillType())->get_meta());
                        if ($document_type){
                            $this->document_types[] = $document_type;
                        }
                    }
                    elseif ($document_key == "receipt"){
                        $document_type = $this->document_type_by_switch($value,(new ReceiptType())->get_meta());
                        if ($document_type){
                            $this->document_types[] = $document_type;
                        }
                    }
//                    elseif ($document_key == "requisition"){
//                        $document_type = $this->document_type_by_switch($value,(new RequisitionType())->get_meta());
//                        if ($document_type){
//                            $this->document_types[] = $document_type;
//                        }
//                    }
                    elseif ($document_key == "transfer"){
                        $document_type = $this->document_type_by_switch($value,(new TransferType())->get_meta());
                        if ($document_type){
                            $this->document_types[] = $document_type;
                        }
                    }
                    elseif ($document_key == "manufacture"){
                        $document_type = $this->document_type_by_switch($value,(new ManufactureType())->get_meta());
                        if ($document_type){
                            $this->document_types[] = $document_type;
                        }
                    }


                }
            }
        }
        else{
            $this->document_types = (new DocumentTypeSetter($this->assistant->crud->connection))->document_types;

        }

    }

    public function get_type_options(){
        foreach ($this->document_types as $document_type){
            foreach ($document_type['options'] as $type_option){
                $name = $document_type['name']." ".$type_option['name'];
                $this->document_type_options[] = (new DocumentTypeOptionMetaCreator($name,$type_option['id'],$document_type['id'],$type_option['label']))->get_meta();
            }
        }
        return $this->document_type_options;
    }

    public function get_document_elements(){
        foreach ($this->document_types as $document_type){
            foreach ($document_type['options'] as $type_option){
                $name = $document_type['name']." ".$type_option['name'];
                foreach ($type_option['options'] as $element){
                    $name = $document_type['name']." > ".$type_option['name']." > ".$element['name'];
                    $this->document_elements[] = (new DocumentElementMetaCreator($name,$element['id'],$type_option['id'],$document_type['id']))->get_meta();
                }

            }
        }
        return $this->document_elements;
    }

    function document_type_option_name($document_type,$type_option){
        $result = "";
        $array_instance = new ArrayAction();
        $document_type_info = $array_instance->query_in_array($this->document_types,array("id" => $document_type));
        if ($document_type_info){
            $options = $document_type_info['options'];
            $keys = array(
                "id"=> $type_option
            );
            $option_info = $array_instance->filter_in_array($options,$keys,false);
            if ($option_info){
                $result = $option_info['name'];
            }
        }
        return $result;
    }

    function document_type_name($document_type){
        $result = "";
        $array_instance = new ArrayAction();
        $document_type_info = $array_instance->query_in_array($this->document_types,array("id" => $document_type));
        if ($document_type_info){
            $name = $document_type_info['name'];
            $result = $name;
        }
        return $result;
    }
    function document_elements_by_id($document_type_option_id){
        $result = array();
        if ($document_type_option_id == 1){
            $result = ( new SaleInvoiceOption())->options;
        }
        elseif ($document_type_option_id == 2){
            $result = (new SaleReturnOption())->options;
        }
        elseif ($document_type_option_id == 3){
            $result = (new DelivleryChallanOption())->options;
        }
        elseif ($document_type_option_id == 4){
            $result = (new DeliveryChangeOption())->options;
        }
        elseif ($document_type_option_id == 5){
            $result = (new UndeliveredCancelOption())->options;
        }
        elseif ($document_type_option_id == 20){
            $result = (new UndeliveredSaleOption())->options;
        }
        elseif ($document_type_option_id == 21){
            $result = (new UndeliveredSaleOption())->options;
        }
        elseif ($document_type_option_id == 6){
            $result = ( new PurchaseBillOption())->options;
        }
        elseif ($document_type_option_id == 7){
            $result = (new PurchaseReturnOption())->options;
        }
        elseif ($document_type_option_id == 8){
            $result = (new TransferBillOption())->options;
        }
        elseif ($document_type_option_id == 9){
            $result = (new ReceiveBillOption())->options;
        }
        elseif ($document_type_option_id == 10){
            $result = (new MerchantOption())->options;
        }
        elseif ($document_type_option_id == 14){
            $result = ( new RawToFinishGoodsOption())->options;
        }
        elseif ($document_type_option_id == 17){
            $result = ( new OpeningBalanceStockOption())->options;
        }
        elseif ($document_type_option_id == 18){
            $result = ( new OpeningBalanceUserOption())->options;
        }
        elseif ($document_type_option_id == 19){
            $result = ( new OpeningBalanceBankCashOption())->options;
        }
        elseif ($document_type_option_id == 15){
            $result = ( new ReceiptCollectionOption())->options;
        }
        elseif ($document_type_option_id == 29){
            $result = ( new ReceiptCollectionFromCustomerOption())->options;
        }

        elseif ($document_type_option_id == 16){
            $result = ( new ReceiptPaymentOption())->options;
        }
        elseif ($document_type_option_id == 30){
            $result = ( new ReceiptPaymentToSupplierOption())->options;
        }


        elseif ($document_type_option_id == 23){
            $result = ( new ReceiptPaymentOption())->options;
        }
        elseif ($document_type_option_id == 12){
            $result = ( new StockInVoucherOption())->options;
        }
        elseif ($document_type_option_id == 13){
            $result = ( new StockOutVoucherOption())->options;
        }
        elseif ($document_type_option_id == 23){
            $result = ( new StockInVoucherReceiveOption())->options;
        }
        elseif ($document_type_option_id == 24){
            $result = ( new StockOutReceiveVoucherOption())->options;
        }
        elseif ($document_type_option_id == 28){
            $result = ( new TransferEarningOption())->options;
        }




        return $result;
    }
}
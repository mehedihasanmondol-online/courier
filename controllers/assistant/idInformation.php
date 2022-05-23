<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 4:56 PM
 */

class IdInformation
{
    function id_info($id,$info_type){
        $id_type = substr($id,0,3);
        $serial = substr($id,3,10);
        $user_row_id = substr($id,13,10);
        $device_row_id = substr($id,23,10);
        $option = substr($id,33,33);
        $self = $id_type.$serial.$user_row_id.$device_row_id;
        if ($info_type == "type"){
            return $id_type;
        }
        elseif ($info_type == "serial"){
            return $serial;
        }
        elseif ($info_type == "user_row_id"){
            return $user_row_id;
        }
        elseif ($info_type == "device_row_id"){
            return $device_row_id;
        }
        elseif ($info_type == "option"){
            return $option;
        }
        elseif ($info_type == "self"){
            return $self;
        }
        else{
            throw new Exception("Id info not found");
        }
    }
    function number_to_id($number){
        return str_pad($number,66,0,STR_PAD_RIGHT);
    }
    function type_name($type){
        $data=array_flip($this->id_type());
        return $data[$type] ?? '';
    }

    function id_type_name($user_id){
        try{
            $id_info=$this->id_info($user_id,"type");
        }catch (Exception $exception){
            return false;
        }
        return $type_name=$this->type_name($id_info);
    }
    function id_type($type=''){
        //for ensure last update type is available
        $data=array(
            "system_designer" => "000",
            "admin" =>"001",
            "worker" =>"002",
            "seller" =>"003",
            "item" =>"004",
            "chemist" =>"005",
            "vendor" =>"006",
            "raw_item" =>"007",
            "batch" =>"008",
            "document" =>"009",
            "bank_cash" =>"010",
            "branch" =>"011",
            "customer" =>"012",
            "transport" =>"013",
            "special_item" =>"014",
            "branch_item" =>"015",
            "map_source" =>"016",
            "customer_vendor_item" =>"017",
            "recognition_slip" =>"018",
            "customer_controller" =>"019",
            "courier" =>"020",
            "drug" =>"021",
            "delivery_center" =>"022",
            "showroom" =>"023",
            "factory" =>"024",
            "warehouse" =>"025",
            "office" =>"026",
            "branch_item_size" =>"027",
            "branch_item_inventory_type" =>"028",
            "combined_additional_stock" =>"029",
            "doctor" =>"030",
        );
        if ($type){
            if (isset($data[$type])){
                return $data[$type];
            }else{
                return false;
            }
        }
        else{
            return $data;
        }

        /// option types maybe below
        //.. member_id,any user_id,
    }

    function id_type_option($type=''){
        //for ensure last update type is available
        $data=array(
            "invoice" => "1",
            "bill" => "2",
            "receipt" => "3",
            "branch_item" => "4",
            "bank_cash" => "5",
            "service" => "6",
            "sms" => "7",
            "manufacture" => "8",
            "customer_vendor_item" => "9",
            "recognition" => "10",
            "order" => "11",
            "wallet" => "12",
        );
        if ($type){
            if (isset($data[$type])){
                return $data[$type];
            }else{
                return false;
            }
        }
        else{
            return $data;
        }

        /// option types maybe below
        //.. member_id,any user_id,
    }
    function member_id_prefix($type=""){
        $data = array(
            "admin" => 'A',
            "system_designer" => "S",
            "worker" => "W",
            "seller" => "SS",
            "chemist" => "C",
            "vendor" => "V",
            "customer" => "CR",
            "raw_item" => "R",


            "due_sale" => "DS",
            "gdn" => "GD",
            "cash_bill" => "CB",
            "bill_return" => "BR",
            "due_bill" => "DB",
            "batch_enrolment" => "BE",
            "stock_increment" => "SI",
            "initial_balance" => "IB",
            "cash_memo" => "CM",
            "bill_memo" => "BM",
            "return_cash_memo" => "RCM",
            "return_bill_memo" => "RBM",
            "branch" => "B",
            "transport" => "T",
            "sale_delete" => "SD",
            "bill_delete" => "BD",
            "special_item" => "IS",
            "distribution_bill" => "DN",
            "distributed_bill" => "DT",
            "distributed_bill_memo" => "DTM",
            "transfer_bill" => "TB",
            "transferred_bill" => "TDB",
            "transferred_bill_memo" => "TBM",
            "collection" => "CN",
            "payment" => "PT",
            "tax_payment" => "TP",
            "receipt_memo" => "RM",
            "one_time_service" => "OS",
            "recurring_service" => "RS",
            "service_memo" => "SM",
            "return_bill_delete" => "RBD",
            "sms_recharge" => "SMSR",
            "sms_memo" => "SMSM",
            "materials_and_finished_goods" => "MAFG",
            "send_sms" => "SS",
            "customer_vendor_stock_increment" => "CVSI",
            "recognition_slip" => "RNS",
            "sale_recognition" => "SRN",

            "stock_recognition" => "STRN",
            "stock_out_recognition" => "STORN",
            "damage_out" => "DO",
            "show_room" => "SOR",
            "customer_controller" => "CC",
            "customer_order" => "CO",
            "wallet_recharge" => "WR",
            "courier" => "CRR",
            "prescription" => "PRN",
            "delivery_center" =>"D",
            "showroom" =>"S",
            "factory" =>"F",
            "warehouse" =>"W",
            "office" =>"O",
            "item" =>"I",
            "doctor" =>"DOC",

        );

        if ($type){
            if (isset($data[$type])){
                $result = $data[$type];
                return $result;
            }
            else{
                return false;
            }
        }
        else{
            return $data;
        }
    }
}
<?php
    require_once "../define.php";
    require_once(project_root.'controllers/packages/vendor/autoload.php');

use Mike42\Escpos\PrintConnectors\RawbtPrintConnector;
use Mike42\Escpos\Printer;
use Mike42\Escpos\EscposImage;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\CapabilityProfile;
use Mike42\Escpos\PrintConnectors\DummyPrintConnector;
use Mike42\Escpos\PrintConnectors\CupsPrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use \Gumlet\ImageResize;
$return_object = array(
    "status" => 0,
    "messages" => array(),
    "errors" => array()
);

if (isset($_REQUEST['document_id'])){
    $document_id = $_REQUEST['document_id'];
    $retriever = new retrieve();
    $order_info = $retriever->invoice_bill_info($document_id,false);
    $software_info = $retriever->software_info();
    $user_settings = $retriever->settings_by_controller();

    $paper_size = $user_settings['pos_print']['paper_size'];
    $printer_type = $user_settings['pos_print']['printer_type'];
    $printer_value = $user_settings['pos_print']['printer_value'];
    if ($order_info){

        $cod_available = false;
        $filter = $common->filter_in_array($order_info['items'],array(
            "cash_on_delivery" => 1
        ));
        foreach ($order_info['items'] as $index => $item){
            $line_total = $item['charge'];
            if ($item['rate']){
                $line_total .= " + ".$item['rate'];
            }
            $order_info['items'][$index]['line_total'] = $line_total;
        }
        if ($filter){
            $cod_available = true;
        }
        $column_format = array();
        /// paper size 80 mm column format character length is 48
        if ($paper_size >= 80){
            $column_format = array(
                "sl" => array(
                    "width" => 3,
                    "pad_align" => STR_PAD_RIGHT
                ),
                "name" => array(
                    "width" => 18,
                    "pad_align" => STR_PAD_RIGHT
                ),
                "quantity" => array(
                    "width" => 5,
                    "pad_align" => STR_PAD_RIGHT
                ),
                "charge" => array(
                    "width" => 11,
                    "pad_align" => STR_PAD_RIGHT
                ),
                "rate" => array(
                    "width" => 11,
                    "pad_align" => STR_PAD_LEFT
                ),
            );
        }
        /// paper size 48 mm column format character length is 32
        else{
            $column_format = array(
                "name" => array(
                    "width" => 18,
                    "pad_align" => STR_PAD_RIGHT
                ),
                "quantity" => array(
                    "width" => 3,
                    "pad_align" => STR_PAD_RIGHT
                ),
                "line_total" => array(
                    "width" => 11,
                    "pad_align" => STR_PAD_LEFT
                ),
            );
        }
        $common->folder_maker("media/resize-images");

        $item_line_maker = new TableRowMaker($column_format);
        try{
            /* Fill in your own connector here */
            $profile = CapabilityProfile::load("simple");

            /* Fill in your own connector here */
            $connector = null;
            if (isset($_REQUEST['download'])){
                $connector = new DummyPrintConnector();
            }
            else{
                if ($printer_type == "cups"){
                    $connector = new CupsPrintConnector($printer_value);
                }
                elseif($printer_type == "mobile_bluetooth"){
                    $connector = new RawbtPrintConnector();
                }
                elseif($printer_type == "network"){
                    $connector = new NetworkPrintConnector($printer_value, 9100);
                }
                elseif($printer_type == "linux_usb"){
                    $connector = new FilePrintConnector($printer_value);
                }
                elseif($printer_type == "windows_usb" or $printer_type == "windows_lpt" or $printer_type == "smb"){
                    $connector = new WindowsPrintConnector($printer_value);
                }
                elseif($printer_type == "windows_usb"){
                    $connector = new WindowsPrintConnector("LPT1");
                }
                else{
                    $return_object['errors'][] = "Unknown printer type";
                }
            }
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            $printer = null;
            if ($printer_type == "mobile_bluetooth"){
                $printer = new Printer($connector, $profile);
            }
            else{
                $printer = new Printer($connector);
            }


            /* Information for the receipt */
            $items = array();
            foreach ($order_info['items'] as $index => $order_item){
                $sl = $index + 1;
                if ($paper_size >= 80){
                    $items[] = $item_line_maker->item(array(
                        "sl" => $sl,
                        "name" => $order_item['name'],
                        "quantity" => $order_item['quantity'],
                        "charge" => $order_item['charge'],
                        "rate" => $order_item['rate'],
                    ));
                }
                else{
                    $items[] = $item_line_maker->item(array(
                        "name" => $order_item['name'],
                        "quantity" => $order_item['quantity'],
                        "line_total" => $order_item['line_total'],
                    ));
                }

            }
//        echo "<pre>";
//        print_r($items);
            /* Start the printer */


            $printer = new Printer($connector);
            $logged_user_id = $common->logged_user_id();
            $logo_file_path = project_root.$software_info['pos_print_logo']['image'];
            if (file_exists($logo_file_path)){
                $printer -> setJustification(Printer::JUSTIFY_CENTER);
                $logo = EscposImage::load($logo_file_path, false);
                $file_name = $common->get_file_name($logo_file_path);
                $new_file_path = project_root."media/resize-images/".$file_name;
                if (!file_exists($new_file_path)){
                    $image = new ImageResize($logo_file_path);
                    $output = $image->resize(200, 200);
                    $image->save($new_file_path);
                }

                if ($new_file_path and $software_info['pos_print_logo']['logo_switch']){
                    /* Print top logo */
                    if ($profile->getSupportsGraphics()) {
                        $printer->graphics($logo);
                    }
                    if ($profile->getSupportsBitImageRaster() && !$profile->getSupportsGraphics()) {
                        $printer->bitImage($logo);
                    }
                    $printer->feed();
                }
            }



            /* Name of branch */
            $printer -> selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
            $printer -> text($software_info['company_name']."\n");
            $printer->feed();
            $printer -> selectPrintMode();

            /// invoice and user info
            $printer->setJustification();

            if ($software_info['multiple_branch']){
                $branch_id = $order_info['branch_id'];
                $branch_info = $retriever->branch_info($branch_id);
                if ($branch_info){
                    $printer -> text("Branch: ".$branch_info['name']."\n");
                }
            }

            $printer -> text("Invoice no: ".$order_info['member_id']."\n");
            $printer -> text("Customer: ".$order_info['receiver_name']."\n");
            $printer -> text("Address : ".$order_info['receiver_address_line_1']."\n");
            $printer -> text("Mobile : ".$order_info['receiver_mobile']."\n");






//            if ($branch_info){
//                $printer -> text("Address: ".$branch_info['address']."\n");
//                $printer -> text("Phone: ".$branch_info['contact_number']."\n");
//            }

            $printer -> feed();

            /* Title of receipt */
            $printer -> setJustification(Printer::JUSTIFY_CENTER);
            $printer -> setEmphasis(true);
            $printer -> text("==".strtoupper($order_info['document_type'])."==\n");
            $printer->feed();
            $printer -> setEmphasis(false);

            /* Items */
            $printer -> setJustification();
            $items_heading_row = array();
            if ($paper_size >= 80){
                $items_heading_row = array(
                    "sl" => "SL",
                    "name" => "Item",
                    "quantity" => "QNT",
                    "charge" => "Charge",
                    "rate" => "Rate",
                );
            }
            else{
                $items_heading_row = array(
                    "name" => "Item",
                    "quantity" => "QNT",
                    "line_total" => "Amount",
                );
            }



            $heading_lines = $item_line_maker->item($items_heading_row);
            $printer->text($item_line_maker->devider_line("-",$paper_size)."\n");

            $printer -> setEmphasis(true);
            foreach ($heading_lines as $text){
                $printer -> text($text."\n");
            }
            $printer -> setEmphasis(false);
            $printer->initialize(); // reset
            if ($items){
                $printer->text($item_line_maker->devider_line("-",$paper_size)."\n");
            }

            foreach ($items as $item_lines) {
                foreach ($item_lines as $line_text){
                    $printer -> text($line_text."\n");
                }
                $printer->text($item_line_maker->devider_line("-",$paper_size)."\n");

            }

            $item_value = new item('Item value', $order_info['total_rate'],false,$paper_size);
            $service_charge = new item('Service charge', $order_info['total_charge'],false,$paper_size);
            $grand_total = new item('Grand total', $order_info['grand_total'],false,$paper_size);
            $total_return = new item('Return', $order_info['total_return'],false,$paper_size);
            $round_amount = new item('Round', $order_info['round_amount'],false,$paper_size);
            $net_payable_amount = new item('Payable amount', $order_info['net_payable_amount'],false,$paper_size);

            /* Date is kept the same for testing */
            $date = date('l jS \of F Y h:i:s A');

            if ($order_info['total_rate'] > 0){
                $printer -> setEmphasis(true);
                $printer -> text($item_value);
                $printer -> setEmphasis(false);

                $printer -> setEmphasis(true);
                $printer -> text($service_charge);
                $printer -> setEmphasis(false);

            }
            $printer -> setEmphasis(true);
            $printer -> text($grand_total);
            $printer -> setEmphasis(false);
            if ($order_info['total_return'] > 0){
                $printer -> setEmphasis(true);
                $printer -> text($total_return);
                $printer -> setEmphasis(false);
            }
            if ($order_info['round_amount'] > 0){
                $printer -> setEmphasis(true);
                $printer -> text($round_amount);
                $printer -> setEmphasis(false);
            }

            $printer->feed();

            $printer->text($item_line_maker->devider_line("-",$paper_size)."\n");
            $printer -> setEmphasis(true);
            $printer -> text($net_payable_amount);
            $printer -> setEmphasis(false);

            /* Footer */
            $printer -> feed();
            $printer -> setJustification(Printer::JUSTIFY_LEFT);

            $printer -> feed();

            $qrcode_file_path = project_root.$order_info['qrcode'];
            if (file_exists($qrcode_file_path)){
                $file_name = $common->get_file_name($qrcode_file_path);
                $new_file_path = project_root."media/resize-images/".$file_name;
                if (!file_exists($new_file_path)){
                    $image = new ImageResize($qrcode_file_path);
                    $output = $image->resize(200, 200);
                    $image->save($new_file_path);
                }

                $qrcode = EscposImage::load($new_file_path, false);
                $printer -> setJustification(Printer::JUSTIFY_CENTER);
                /* Print qrcode */
                if ($profile->getSupportsGraphics()) {
                    $printer->graphics($qrcode);
                }
                if ($profile->getSupportsBitImageRaster() && !$profile->getSupportsGraphics()) {
                    $printer->bitImage($qrcode);
                }
                $printer->feed();
                $printer->feed();
                $printer->feed();
            }


            /*notes*/
            $printer -> setJustification(Printer::JUSTIFY_LEFT);
            $pos_print_notes = $software_info['pos_print_notes'];
            if ($pos_print_notes){
                foreach ($pos_print_notes as $note){
                    $printer -> text($note."\n");
                }
                $printer->feed();
            }

            $printer -> setJustification(Printer::JUSTIFY_CENTER);
            $printer -> text($date . "\n");
            $printer->feed(2);


            if (isset($_REQUEST['download'])){
                // Get the data out as a string
                $data = $connector -> getData();

                // Return it, check the manual for specifics.
                header('Content-type: application/octet-stream');
                header('Content-Length: '.strlen($data));
                echo $data;
            }
            else{
                /* Cut the receipt and open the cash drawer */
                $printer -> cut();
                $printer -> pulse();
            }

            $printer -> close();
        }catch (Exception $exception){
            $return_object['errors'][] = "Couldn't print to this printer: " . $exception -> getMessage();
        }



    }
    else{
        $return_object['errors'][] = "Order info not found";
    }


}
else{
    $return_object['errors'][] = "Order id undefined";
}

$common = new common();
echo json_encode($return_object);


?>
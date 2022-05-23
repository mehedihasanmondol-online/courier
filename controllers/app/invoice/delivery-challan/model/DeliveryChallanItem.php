<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/8/2021
 * Time: 1:31 PM
 */

namespace App\DeliveryChallanItem\Model;

trait DeliveryChallanItemTrait{
    public $id = "";
    public $document_id = "";
    public $branch_item_id = "";
    public $unit_id = "";
    public $branch_item_size_id = "";
    public $branch_item_inventory_type_id = "";
    public $quantity = "";
    public $rate = "";
    public $line_total = "";
    public $flat_quantity = "";
    public $return_quantity = "";
    public $bonus_quantity = "";
    public $change_in_line_total = "";
    public $change_out_line_total = "";
    public $change_balance = "";
    public $change_in_quantity = "";
    public $change_out_quantity = "";
    public $invoice_bonus_quantity_available = "";

}

class DeliveryChallanItem
{
    use DeliveryChallanItemTrait;
}

class DeliveryChallanItemSchema implements \ModelInterface {
    use DeliveryChallanItemTrait;
    public function get_schema(){
        /// to be continue when available time

//        $this->type = new \ModelFieldDesigner("type","30","varchar","index","");
//        $this->type_option = new \ModelFieldDesigner("type","30","varchar","index","");
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class DeliveryChallanItemView extends DeliveryChallanItem {
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_challan_items.branch_item_id";
        $this->quantity = "invoice_delivery_challan_items.quantity";
        $this->unit_id = "invoice_delivery_challan_items.unit_id";
        $this->document_id = "invoice_delivery_challan_items.document_id";
    }
}

class DeliveryChallanItemDocumentView extends DeliveryChallanItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $name = "items.name";
    public $item_id = "items.item_id";
    public $default_unit_id = "items.default_unit_id";
    public $bangla_item_name = "items.bangla_item_name";
    public $sale_document_id = "invoice_delivery_challans.document_id_of as sale_document_id";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_challan_items.branch_item_id";
        $this->quantity = "invoice_delivery_challan_items.quantity";
        $this->unit_id = "invoice_delivery_challan_items.unit_id";
        $this->document_id = "invoice_delivery_challan_items.document_id";
        $this->flat_quantity = "invoice_delivery_challan_items.flat_quantity";
        $this->bonus_quantity = "invoice_delivery_challan_items.bonus_quantity";
        $this->return_quantity = "invoice_delivery_challan_items.return_quantity";
        $this->change_in_quantity = "invoice_delivery_challan_items.change_in_quantity";
        $this->change_out_quantity = "invoice_delivery_challan_items.change_out_quantity";
        $this->invoice_bonus_quantity_available = "invoice_delivery_challan_items.invoice_bonus_quantity_available";
    }
}

class DeliveryChallanDocumentItemCustomPropertyView{
    public $selected_unit_bonus_quantity = "";
    public $return_possibility = "";
    public $line_action = "";
    public $adjustable_quantity = "";
    public $invoice_bonus_quantity_available = "";
}

class DeliveryChallanItemDocumentChangeView extends DeliveryChallanItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $default_unit_id = "items.default_unit_id";
    public $name = "items.name";
    public $bangla_item_name = "items.bangla_item_name";
    public $item_id = "items.item_id";
    public $document_member_id = "documents.member_id as document_member_id";
    public $document_time = "documents.time";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";

    public function __construct()
    {
        $this->quantity = "invoice_delivery_challan_items.quantity";
        $this->unit_id = "invoice_delivery_challan_items.unit_id";
        $this->document_id = "invoice_delivery_challan_items.document_id";
        $this->flat_quantity = "invoice_delivery_challan_items.flat_quantity";
        $this->bonus_quantity = "invoice_delivery_challan_items.bonus_quantity";
    }
}
class DeliveryChallanItemReturnableView extends DeliveryChallanItem {
    public $member_id = "documents.member_id";
    public $sale_document_id = "invoice_delivery_challans.document_id_of as sale_document_id";
    public $item_id = "items.item_id";
    public $time = "documents.time";
    public $default_unit_id = "items.default_unit_id";
    public $unit_name = "item_units.unit_name";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public $adjustable_quantity = "invoice_delivery_challan_items.flat_quantity - invoice_delivery_challan_items.return_quantity as adjustable_quantity";
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_challan_items.branch_item_id";
        $this->document_id = "invoice_delivery_challan_items.document_id";
        $this->quantity = "invoice_delivery_challan_items.quantity";
        $this->unit_id = "invoice_delivery_challan_items.unit_id";
        $this->rate = "invoice_delivery_challan_items.rate";
        $this->branch_item_size_id = "invoice_delivery_challan_items.branch_item_size_id";
        $this->branch_item_inventory_type_id = "invoice_delivery_challan_items.branch_item_inventory_type_id";
    }
}

class DeliveryChallanItemReturnableCustomPropertyView {
    public $selected_unit_adjustable_quantity = 0;
}

class DeliveryChallanItemChangeableView extends DeliveryChallanItem {
    public $member_id = "documents.member_id";
    public $sale_document_id = "invoice_delivery_challans.document_id_of as sale_document_id";
    public $item_id = "items.item_id";
    public $time = "documents.time";
    public $default_unit_id = "items.default_unit_id";
    public $unit_name = "item_units.unit_name";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public $adjustable_quantity = "(invoice_delivery_challan_items.flat_quantity - invoice_delivery_challan_items.return_quantity) - invoice_delivery_challan_items.change_in_quantity  as adjustable_quantity";
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_challan_items.branch_item_id";
        $this->document_id = "invoice_delivery_challan_items.document_id";
        $this->quantity = "invoice_delivery_challan_items.quantity";
        $this->unit_id = "invoice_delivery_challan_items.unit_id";
        $this->rate = "invoice_delivery_challan_items.rate";
        $this->branch_item_size_id = "invoice_delivery_challan_items.branch_item_size_id";
        $this->branch_item_inventory_type_id = "invoice_delivery_challan_items.branch_item_inventory_type_id";
    }
}

class DeliveryChallanItemChangeableCustomPropertyView {
    public $selected_unit_adjustable_quantity = 0;
}




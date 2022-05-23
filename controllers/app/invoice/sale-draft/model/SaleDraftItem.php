<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 8:25 AM
 */

namespace App\SaleDraftItem\Model;


use App\SaleItem\Model\SaleItemTrait;

class SaleDraftItem
{
    use SaleItemTrait;
}
class SaleDraftItemSchema implements \ModelInterface {
    use SaleItemTrait;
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

class SaleDraftItemView extends SaleDraftItem {
    public function __construct()
    {
        $this->quantity = "invoice_draft_sale_items.quantity";
        $this->rate = "invoice_draft_sale_items.rate";
        $this->line_total = "invoice_draft_sale_items.line_total";
        $this->vat = "invoice_draft_sale_items.vat";
        $this->grand_line_total = "invoice_draft_sale_items.grand_line_total";
    }
}
class SaleDraftCopyItemView extends SaleDraftItem {
    public function __construct()
    {
        $this->branch_item_id = "invoice_draft_sale_items.branch_item_id";
        $this->branch_item_size_id = "invoice_draft_sale_items.branch_item_size_id";
        $this->branch_item_inventory_type_id = "invoice_draft_sale_items.branch_item_inventory_type_id";
        $this->unit_id = "invoice_draft_sale_items.unit_id";
        $this->quantity = "invoice_draft_sale_items.quantity";
        $this->rate = "invoice_draft_sale_items.rate";
        $this->vat_type = "invoice_draft_sale_items.vat_type";
        $this->flat_vat = "invoice_draft_sale_items.flat_vat";
    }
}

class SaleItemDocumentView extends SaleDraftItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $default_unit_name = "default_unit_info.unit_name as default_unit_name";
    public $name = "items.name";
    public $bangla_item_name = "items.bangla_item_name";
    public $default_unit_id = "items.default_unit_id";
    public $item_id = "items.item_id";
    public $document_member_id = "documents.member_id as document_member_id";
    public function __construct()
    {
        $this->unit_id = "invoice_draft_sale_items.unit_id";
        $this->branch_item_size_id = "invoice_draft_sale_items.branch_item_size_id";
        $this->branch_item_inventory_type_id = "invoice_draft_sale_items.branch_item_inventory_type_id";
        $this->quantity = "invoice_draft_sale_items.quantity";
        $this->branch_item_id = "invoice_draft_sale_items.branch_item_id";
        $this->flat_quantity = "invoice_draft_sale_items.flat_quantity";
        $this->rate = "invoice_draft_sale_items.rate";
        $this->line_total = "invoice_draft_sale_items.line_total";
        $this->vat = "invoice_draft_sale_items.vat";
        $this->flat_vat = "invoice_draft_sale_items.flat_vat";
        $this->grand_line_total = "invoice_draft_sale_items.grand_line_total";
        $this->bonus_quantity = "invoice_draft_sale_items.bonus_quantity";
        $this->return_quantity = "invoice_draft_sale_items.return_quantity";
        $this->changed_quantity = "invoice_draft_sale_items.changed_quantity";
        $this->canceled_quantity = "invoice_draft_sale_items.canceled_quantity";
        $this->delivered_quantity = "invoice_draft_sale_items.delivered_quantity";
        $this->delivered_bonus_quantity = "invoice_draft_sale_items.delivered_bonus_quantity";
    }
}

class SaleItemDocumentCustomPropertyView{
    public $return_possibility = 0;
    public $line_action = 0;
    public $adjustable_quantity = 0;
    public $undelivered_bonus_quantity = 0;
    public $selected_unit_adjustable_quantity = 0;
    public $selected_unit_bonus_quantity = 0;
}
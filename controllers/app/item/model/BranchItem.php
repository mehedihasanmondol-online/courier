<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:50 AM
 */

namespace App\BranchItem\Model;

trait BranchItemTrait{
    public $id = "";
    public $branch_id = "";
    public $item_id = "";
    public $branch_item_id = "";
    public $stock = "";
    public $time = "";
    public $active = "";
    public $average_rate = "";
}

class BranchItem
{
    use BranchItemTrait;
}

class BranchItemSchema implements \ModelInterface{
    use BranchItemTrait;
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

class BranchItemView {
    use BranchItemTrait;

    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->branch_id = "branch_items.branch_id";
        $this->active = "branch_items.active";
        $this->average_rate = "branch_items.average_rate";
        $this->stock = "branch_items.stock";

    }
}

class BranchItemMigrationView {
    use BranchItemTrait;

    public $default_unit_id = "items.default_unit_id";

    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->branch_id = "branch_items.branch_id";
        $this->active = "branch_items.active";
        $this->average_rate = "branch_items.average_rate";
        $this->stock = "branch_items.stock";

    }
}

class BranchItemRateView {
    use BranchItemTrait;
    public $purchase_price = "items.purchase_price";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->branch_id = "branch_items.branch_id";
        $this->active = "branch_items.active";
        $this->average_rate = "branch_items.average_rate";
        $this->stock = "branch_items.stock";

    }
}


class BranchItemStockView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name";
    public $name = "items.name";
    public $default_unit_id = "items.default_unit_id";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->stock = "stock_update.accural_balance as stock";
    }
}

class BranchItemStockFlowView extends BranchItem {

    public $unit_name = "default_unit_info.unit_name";
    public $name = "items.name";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->stock = "branch_items.stock";
    }
}

class BranchItemSizeStockFlowView extends BranchItem {

    public $unit_name = "default_unit_info.unit_name";
    public $size = "size_tag.tag as size";
    public $name = "items.name";
    public function __construct()
    {
        $this->branch_item_id = "branch_item_sizes.branch_item_size_id as branch_item_id";
        $this->item_id = "branch_items.item_id";
    }
}

class BranchItemIdsView extends BranchItem {

    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
    }
}

class BranchItemExportView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name as unit";
    public $name = "items.name";
    public $quantity = "0 as quantity";
    public $purchase_price = "items.purchase_price as rate";
    public $default_unit_id = "items.default_unit_id as unit_id";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->branch_id = "branch_items.branch_id";
    }
}

class BranchItemSizeExportView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name as unit";
    public $name = "items.name";
    public $quantity = "0 as quantity";
    public $purchase_price = "items.purchase_price as rate";
    public $size = "size_tag.tag as size";
    public $item_size_id = "item_sizes.id as item_size_id";
    public $default_unit_id = "items.default_unit_id as unit_id";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->branch_id = "branch_items.branch_id";
    }
}

class BranchItemInventoryTypeExportView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name as unit";
    public $name = "items.name";
    public $quantity = "0 as quantity";
    public $purchase_price = "items.purchase_price as rate";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public $inventory_type_id = "item_inventory_types.id as inventory_type_id";
    public $default_unit_id = "items.default_unit_id as unit_id";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->branch_id = "branch_items.branch_id";
    }
}

class BranchItemSizeAndInventoryTypeExportView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name as unit";
    public $name = "items.name";
    public $quantity = "0 as quantity";
    public $purchase_price = "items.purchase_price as rate";
    public $size = "size_tag.tag as size";
    public $size_id = "item_sizes.id as size_id";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public $inventory_type_id = "item_inventory_types.id as inventory_type_id";

    public $default_unit_id = "items.default_unit_id as unit_id";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->branch_id = "branch_items.branch_id";
    }
}

class BranchItemStockSaleView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name";
    public $name = "items.name";
    public $default_unit_id = "items.default_unit_id";
    public $promotion_status = "items.promotion_status";
    public $promotion_category = "items.promotion_category";
    public $vat_amount = "items.vat_amount";
    public $vat_type = "items.vat_type";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->stock = "stock_update.accural_balance as stock";
    }
}

class BranchItemSelectizeView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name";
    public $name = "items.name";
    public $selling_price = "items.selling_price";
    public $purchase_price = "items.purchase_price";
    public $vat_type = "items.vat_type";
    public $vat_amount = "items.vat_amount";
    public $default_unit_id = "items.default_unit_id";
    public $model_number = "items.model_number";
    public $style = "items.style";
    public $brand = "brand_tag.tag as brand";
    public $promotion_status = "items.promotion_status";
    public $promotion_category = "items.promotion_category";
    public $promotion_start_time = "items.promotion_start_time";
    public $promotion_end_time = "items.promotion_end_time";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->stock = "stock_update.accural_balance as stock";
    }
}
class BranchItemPosView {
    use BranchItemTrait;
    public $unit_name = "default_unit_info.unit_name";
    public $name = "items.name";
    public $selling_price = "items.selling_price";
    public $purchase_price = "items.purchase_price";
    public $vat_type = "items.vat_type";
    public $vat_amount = "items.vat_amount";
    public $default_unit_id = "items.default_unit_id";
    public $model_number = "items.model_number";
    public $style = "items.style";
    public $brand = "brand_tag.tag as brand";
    public $image = "items.image";
    public $promotion_status = "items.promotion_status";
    public $promotion_category = "items.promotion_category";
    public $promotion_start_time = "items.promotion_start_time";
    public $promotion_end_time = "items.promotion_end_time";
    public function __construct()
    {
        $this->branch_item_id = "branch_items.branch_item_id";
        $this->item_id = "branch_items.item_id";
        $this->stock = "stock_update.accural_balance as stock";
    }
}

class BranchItemPropertyView extends BranchItemRateView {
    public $increment_string = true;
}


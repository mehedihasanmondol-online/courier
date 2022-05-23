<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/16/2021
 * Time: 10:48 AM
 */

namespace App\Item\Model;


trait ItemTrait
{
    public $id = "";
    public $item_id = "";
    public $account_id = "";
    public $name = "";
    public $code = "";
    public $category_id = "";
    public $selling_price = "";
    public $purchase_price = "";
    public $offer_price = "";
    public $barcode = "";
    public $image = "";
    public $notification_switch = "";
    public $notification_amount = "";
    public $vat_type = "";
    public $vat_amount = "";
    public $default_unit_id = "";
    public $preview_unit_id = "";
    public $active = "";
    public $time = "";
    public $for_sale = "";
    public $for_purchase = "";
    public $tax_account_id = "";
    public $model_number = "";
    public $brand_id = "";
    public $group_id = "";
    public $bangla_item_name = "";
    public $promotion_status = "";
    public $promotion_start_time = "";
    public $promotion_end_time = "";
    public $promotion_category = "";
    public $member_id = "";
    public $country_of_origin = "";
    public $style = "";

}

class Item{
    use ItemTrait;
}

class ItemSchema implements \ModelInterface{
    use ItemTrait;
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

class ItemView {
    use ItemTrait;
    public $category = "category_tag.tag as category";
    public $brand = "brand_tag.tag as brand";
    public $group_name = "group_tag.tag as group_name";
    public $default_unit_name = "default_unit_info.unit_name as default_unit_name";
    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->account_id = "items.account_id";
        $this->name = "items.name";
        $this->bangla_item_name = "items.bangla_item_name";
        $this->code = "items.code";
        $this->category_id = "items.category_id";
        $this->selling_price = "items.selling_price";
        $this->purchase_price = "items.purchase_price";
        $this->offer_price = "items.offer_price";
        $this->barcode = "items.barcode";
        $this->image = "items.image";
        $this->notification_switch = "items.notification_switch";
        $this->notification_amount = "items.notification_amount";
        $this->vat_type = "items.vat_type";
        $this->vat_amount = "items.vat_amount";
        $this->default_unit_id = "items.default_unit_id";
        $this->tax_account_id = "items.tax_account_id";
        $this->model_number = "items.model_number";
        $this->brand_id = "items.brand_id";
        $this->group_id = "items.group_id";
        $this->promotion_status = "items.promotion_status";
        $this->promotion_category = "items.promotion_category";
        $this->promotion_end_time = "items.promotion_end_time";
        $this->promotion_start_time = "items.promotion_start_time";
        $this->member_id = "items.member_id";
        $this->active = "items.active";
        $this->country_of_origin = "items.country_of_origin";
        $this->style = "items.style";

    }
}

class ItemSelectizeView extends Item{
    public $unit_name = "default_unit_info.unit_name";
    public $brand = "brand_tag.tag as brand_name";
    public $group_name = "group_tag.tag as group_name";
    public $category_name = "category_tag.tag as category_name";
    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
        $this->code = "items.code as item_code";
        $this->model_number = "items.model_number";
        $this->style = "items.style";
    }
}
class ItemBasicView extends Item{
    public $unit_name = "default_unit_info.unit_name";
    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
    }
}

class ItemStockValueView extends Item{
    public $unit_name = "default_unit_info.unit_name";
    public $brand = "brand_tag.tag as brand_name";
    public $group_name = "group_tag.tag as group_name";
    public $category_name = "category_tag.tag as category_name";

    public $total_assigned = "count(branch_items.id) as total_assigned";

    public $total_stock = "sum(stock_update.accural_balance) as total_stock";
    public $stock_value = "sum(value_stock_update.accural_balance) as total_stock_value ";


    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
        $this->code = "items.code as item_code";
        $this->model_number = "items.model_number";
        $this->style = "items.style";
    }
}

class ItemSizeStockValueView extends Item{
    public $unit_name = "default_unit_info.unit_name";
    public $brand = "brand_tag.tag as brand_name";
    public $group_name = "group_tag.tag as group_name";
    public $category_name = "category_tag.tag as category_name";
    public $total_assigned = "count(branch_items.id) as total_assigned";
    public $size = "size_tag.tag as size";

    public $total_stock = "sum(stock_update.accural_balance) as total_stock";
    public $stock_value = "sum(value_stock_update.accural_balance) as total_stock_value ";

    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
        $this->code = "items.code as item_code";
        $this->model_number = "items.model_number";
        $this->style = "items.style";
    }
}

class ItemInventoryTypeStockValueView extends Item{
    public $unit_name = "default_unit_info.unit_name";
    public $brand = "brand_tag.tag as brand_name";
    public $group_name = "group_tag.tag as group_name";
    public $category_name = "category_tag.tag as category_name";
    public $total_assigned = "count(branch_items.id) as total_assigned";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public $total_stock = "sum(stock_update.accural_balance) as total_stock";
    public $stock_value = "sum(value_stock_update.accural_balance) as total_stock_value ";public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
        $this->code = "items.code as item_code";
        $this->model_number = "items.model_number";
        $this->style = "items.style";
    }
}

class ItemSizeAndInventoryTypeStockValueView extends Item{
    public $unit_name = "default_unit_info.unit_name";
    public $brand = "brand_tag.tag as brand_name";
    public $group_name = "group_tag.tag as group_name";
    public $category_name = "category_tag.tag as category_name";

    public $total_stock = "sum(stock_update.accural_balance) as total_stock";
    public $stock_value = "sum(value_stock_update.accural_balance) as total_stock_value ";

    public $total_assigned = "count(branch_items.id) as total_assigned";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public $size = "size_tag.tag as size";
    
    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
        $this->code = "items.code as item_code";
        $this->model_number = "items.model_number";
        $this->style = "items.style";
    }
}



class ItemDataTableView {
    use ItemTrait;
    public $brand = "brand_tag.tag as brand";
    public $rack = "case when rack_tag.id is null then 'Uncategorized' else rack_tag.tag end as rack";
    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
        $this->time = "items.time";
        $this->model_number = "items.model_number";
        $this->style = "items.style";

    }
}

class ItemDataTableEnrolmentView {
    use ItemTrait;
    public $brand = "brand_tag.tag as brand";
    public $stock = "branch_items.stock";
    public function __construct()
    {
        $this->item_id = "items.item_id";
        $this->name = "items.name";
        $this->time = "items.time";
        $this->model_number = "items.model_number";
        $this->style = "items.style";

    }
}

class ItemConfigView {
    use ItemTrait;
    public function __construct()
    {
        $this->name = "items.name";
        $this->default_unit_id = "items.default_unit_id";
        $this->notification_switch = "items.notification_switch";
        $this->promotion_status = "items.promotion_status";

    }
}
class ItemSimpleView {
    use ItemTrait;
    public function __construct()
    {
        $this->item_id = "items.item_id";


    }
}

class ItemPropertyView extends ItemView {
    public $item_units = true;
    public $assigned_branches = true;
    public $promotion_rules = true;
    public $promotion_start_date = true;
    public $promotion_start_hour = true;
    public $promotion_end_date = true;
    public $promotion_end_hour = true;
    public $rack = true;
    public $rack_ids = true;
    public $part_number = true;
    public $part_number_ids = true;
    public $size = true;
    public $size_ids = true;
    public $sizes = true;
    public $inventory_type = true;
    public $inventory_type_ids = true;
    public $inventory_types = true;
    

}

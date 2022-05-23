<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 2:45 PM
 */

namespace App\PromotionRule\Model;

trait PromotionRuleTrait{
    public $id = "";
    public $item_id = "";
    public $unit_id = "";
    public $bonus_category = "";
    public $bonus_type = "";
    public $sale_quantity = "";
    public $amount = "";
    public $active = "";
    public $time = "";
}

class PromotionRule
{
    use PromotionRuleTrait;
}
class PromotionRuleSchema implements \ModelInterface{
    use PromotionRuleTrait;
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

class PromotionRuleView {
    use PromotionRuleTrait;
    public function __construct()
    {
        $this->item_id = "item_promotion_rules.item_id";
        $this->id = "item_promotion_rules.id";
        $this->unit_id = "item_promotion_rules.unit_id";
        $this->unit_id = "item_promotion_rules.unit_id";
        $this->bonus_category = "item_promotion_rules.bonus_category";
        $this->bonus_type = "item_promotion_rules.bonus_type";
        $this->sale_quantity = "item_promotion_rules.sale_quantity";
        $this->amount = "item_promotion_rules.amount";
        $this->active = "item_promotion_rules.active";


    }
}

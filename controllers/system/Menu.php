<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 5:14 PM
 */

class Menu
{
    public $assistant;
    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);

    }

    function menus(){
        $list = array(

            array(
                "id" => 8,
                "menu_name" => "System designers",
                "parent_id" => 1,
                "link" => "handlers/system_designer",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 15,
                "menu_name" => "Feature settings",
                "parent_id" => 1,
                "link" => "settings",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 33,
                "menu_name" => "Bank cashes",
                "parent_id" => 100,
                "link" => "bank-cashes",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 51,
                "menu_name" => "Import items",
                "parent_id" => 1,
                "link" => "import-items",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 165,
                "menu_name" => "Import opening stock",
                "parent_id" => 1,
                "link" => "import-opening-stock",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 108,
                "menu_name" => "Import customers",
                "parent_id" => 1,
                "link" => "import-customers",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 163,
                "menu_name" => "Import suppliers",
                "parent_id" => 1,
                "link" => "import-vendors",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 164,
                "menu_name" => "Import bank cash",
                "parent_id" => 1,
                "link" => "import-bank-cash",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 167,
                "menu_name" => "Import chart of accounts",
                "parent_id" => 1,
                "link" => "import-chart-of-accounts",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 166,
                "menu_name" => "PWA configuration",
                "parent_id" => 1,
                "link" => "pwa-configuration",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


        );
        $client_instance = new Client();
        $setting_instance = new Setting();
        $array_instance = new ArrayAction();
        if ($client_instance->is_main_domain()){
            $list[] = array(
                "id" => 57,
                "menu_name" => "Crons",
                "parent_id" => 1,
                "link" => "crons",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            );
            $list[] = array(
                "id" => 64,
                "menu_name" => "Initiative",
                "parent_id" => 1,
                "link" => "initiate",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            );

            $list[] = array(
                "id" => 68,
                "menu_name" => "Business categories",
                "parent_id" => 1,
                "link" => "business-categories",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            );


        }
        else{

            $list[] = array(
                "id" => 38,
                "menu_name" => "Customers",
                "parent_id" => 2,
                "link" => "customers",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
            );
            $list[] = array(
                "id" => 68,
                "menu_name" => "Business categories",
                "parent_id" => 2,
                "link" => "business-categories",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1
            );


        }

        $list[] = array(
            "id" => 169,
            "menu_name" => "App activation",
            "parent_id" => 1,
            "link" => "app-activation",
            "icon" => "",
            "active" => 1,
            "menu_type" => "single",
            "admin" => 0,
            "promoter" => 0,
            "worker" => 0,
            "system_designer" => 1,
            "side_bar_view" => 1
        );

        // settings wise menu
        $setting_instance->update_property();
        $setting_instance->update_engagement_property();
        $multiple_branch_switch = $setting_instance->multiple_branch;
        if (!$multiple_branch_switch){

            $remove_list = array("add-branch","branches","branch-bank-cashes","branch-items","items");
            foreach ($remove_list as $link){
                $index = $array_instance->index_number_in_array($list,"link",$link);
                if (strlen($index)){
                    array_splice($list,$index,1);
                    if ($link == "branch-items"){
                        $list[] = array(
                            "id" => 40,
                            "menu_name" => "Items",
                            "parent_id" => 2,
                            "link" => "branch-items",
                            "icon" => "",
                            "active" => 1,
                            "menu_type" => "single",
                            "admin" => 1,
                            "seller" => 0,
                            "worker" => 1,
                            "system_designer" => 1,
                            "side_bar_view" => 1
                        );
                    }
                }

            }
        }


        $array_instance->aasort($list,"menu_name");

        $branches_param = $client_instance->logged_user_type() == 'seller' ? "/".$client_instance->logged_user_id() : '';
        $top_menus = array(
            array(
                "id" => 95,
                "menu_name" => "Sales",
                "parent_id" => 0,
                "link" => "invoice",
                "icon" => "<i class='material-icons'>library_books</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 96,
                "menu_name" => "Invoice",
                "parent_id" => 95,
                "link" => "invoice/sale",
                "icon" => "<i class='material-icons'>add_to_queue</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 142,
                "menu_name" => "Draft invoice",
                "parent_id" => 95,
                "link" => "invoice/draft",
                "icon" => "<i class='material-icons'>add_to_queue</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 97,
                "menu_name" => "Delivery challan",
                "parent_id" => 95,
                "link" => "invoice/challan",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 98,
                "menu_name" => "Sales Return",
                "parent_id" => 95,
                "link" => "invoice/return",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 120,
                "menu_name" => "Changes memo",
                "parent_id" => 95,
                "link" => "invoice/change",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 119,
                "menu_name" => "Undelivered",
                "parent_id" => 95,
                "link" => "invoice/undelivered",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 126,
                "menu_name" => "Cancel",
                "parent_id" => 95,
                "link" => "invoice/cancel",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 168,
                "menu_name" => "POS",
                "parent_id" => 95,
                "link" => "pos",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 182,
                "menu_name" => "Invoice money receipt",
                "parent_id" => 95,
                "link" => "invoice/invoice_money_receipt",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
            ),
            array(
                "id" => 183,
                "menu_name" => "Change money receipt",
                "parent_id" => 95,
                "link" => "invoice/change_money_receipt",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
            ),









            array(
                "id" => 42,
                "menu_name" => "Purchases",
                "parent_id" => 0,
                "link" => "bill",
                "icon" => "<i class='material-icons'>account_balance_wallet</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 115,
                "menu_name" => "Bill",
                "parent_id" => 42,
                "link" => "bill/purchase",
                "icon" => "<i class='material-icons'>queue_play_next</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 116,
                "menu_name" => "Purchase return",
                "parent_id" => 42,
                "link" => "bill/return",
                "icon" => "<i class='material-icons'>queue_play_next</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 157,
                "menu_name" => "Transactions",
                "parent_id" => 0,
                "link" => "#",
                "icon" => "<i class='material-icons'>queue_play_next</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 161,
                "menu_name" => "Expense",
                "parent_id" => 157,
                "link" => "receipt/payment",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 160,
                "menu_name" => "Income",
                "parent_id" => 157,
                "link" => "receipt/collection",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 174,
                "menu_name" => "Expense to supplier",
                "parent_id" => 157,
                "link" => "receipt/payment_to_supplier",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 175,
                "menu_name" => "Income from customer",
                "parent_id" => 157,
                "link" => "receipt/collection_from_customer",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 181,
                "menu_name" => "Income from customer money receipt",
                "parent_id" => 157,
                "link" => "receipt/collection_from_customer_money_receipt",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
            ),


            array(
                "id" => 162,
                "menu_name" => "Contra voucher",
                "parent_id" => 157,
                "link" => "receipt/contra",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 34,
                "menu_name" => "Reconciliation",
                "parent_id" => 157,
                "link" => "payment-reconciliations",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 158,
                "menu_name" => "Stock transfer",
                "parent_id" => 157,
                "link" => "bill/transfer",
                "icon" => "<i class='material-icons'>queue_play_next</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 102,
                "menu_name" => "Damage memo",
                "parent_id" => 157,
                "link" => "bill/damage",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 164,
                "menu_name" => "Earning transfer",
                "parent_id" => 157,
                "link" => "transfer/earning-transfer",
                "icon" => "<i class='material-icons'>arrow_forward</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 179,
                "menu_name" => "Manufacture",
                "parent_id" => 0,
                "link" => "#",
                "icon" => "<i class='material-icons'>storefront</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 180,
                "menu_name" => "Template",
                "parent_id" => 179,
                "link" => "manufacture-templates",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 184,
                "menu_name" => "Raw to Finish",
                "parent_id" => 179,
                "link" => "manufacture/raw_to_finish_goods",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 185,
                "menu_name" => "Raw to Pipeline",
                "parent_id" => 179,
                "link" => "manufacture/raw_to_pipeline",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 191,
                "menu_name" => "Pipeline to finish",
                "parent_id" => 179,
                "link" => "manufacture/pipeline_to_finish_goods",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 172,
                "menu_name" => "Engagement",
                "parent_id" => 0,
                "link" => "engagement",
                "icon" => "<i class='material-icons'>spatial_audio_off</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 100,
                "menu_name" => "Add",
                "parent_id" => 0,
                "link" => "#",
                "icon" => "<i class='material-icons'>control_point</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 38,
                "menu_name" => "Customer",
                "parent_id" => 100,
                "link" => "customers",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 23,
                "menu_name" => "Supplier",
                "parent_id" => 100,
                "link" => "vendors",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 13,
                "menu_name" => "Item",
                "parent_id" => 100,
                "link" => "items",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 1,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 36,
                "menu_name" => "Delivery center",
                "parent_id" => 100,
                "link" => "branches/delivery_center",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 152,
                "menu_name" => "Office",
                "parent_id" => 100,
                "link" => "branches/office",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 153,
                "menu_name" => "Factory",
                "parent_id" => 100,
                "link" => "branches/factory",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 154,
                "menu_name" => "Showroom",
                "parent_id" => 100,
                "link" => "branches/showroom",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 155,
                "menu_name" => "Warehouse",
                "parent_id" => 100,
                "link" => "branches/warehouse",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 7,
                "menu_name" => "Admin",
                "parent_id" => 100,
                "link" => "handlers/admin",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 192,
                "menu_name" => "Doctor",
                "parent_id" => 100,
                "link" => "handlers/doctor",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 72,
                "menu_name" => "Chart of accounts",
                "parent_id" => 100,
                "link" => "chart-of-accounts",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 171,
                "menu_name" => "Promotion",
                "parent_id" => 172,
                "link" => "customer-bulk-push-pull",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 170,
                "menu_name" => "Support",
                "parent_id" => 172,
                "link" => "customer-support",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 173,
                "menu_name" => "Settings",
                "parent_id" => 172,
                "link" => "system-notification-settings",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),






            array(
                "id" => 105,
                "menu_name" => "Reports",
                "parent_id" => 0,
                "link" => "#",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 107,
                "menu_name" => "Inventory",
                "parent_id" => 105,
                "link" => "stock-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 106,
                "menu_name" => "Sales",
                "parent_id" => 105,
                "link" => "sales-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 176,
                "menu_name" => "Cash Book",
                "parent_id" => 105,
                "link" => "cash-book-report",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 178,
                "menu_name" => "To be received",
                "parent_id" => 105,
                "link" => "customer-balance-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 189,
                "menu_name" => "To be paid out",
                "parent_id" => 105,
                "link" => "supplier-balance-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 187,
                "menu_name" => "Customer statement",
                "parent_id" => 105,
                "link" => "customer-statement-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 188,
                "menu_name" => "Supplier statement",
                "parent_id" => 105,
                "link" => "supplier-statement-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 186,
                "menu_name" => "Sales tax",
                "parent_id" => 105,
                "link" => "sales-tax-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 75,
                "menu_name" => "A/C Transactions",
                "parent_id" => 105,
                "link" => "transactions-report",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 83,
                "menu_name" => "Trial Balance",
                "parent_id" => 105,
                "link" => "trial-balance-report",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 76,
                "menu_name" => "Cash Flow",
                "parent_id" => 105,
                "link" => "cash-flow-report",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 74,
                "menu_name" => "Profit & Loss",
                "parent_id" => 105,
                "link" => "profit-and-loss-report",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 84,
                "menu_name" => "Balance Sheet",
                "parent_id" => 105,
                "link" => "balance-sheet-report",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 190,
                "menu_name" => "Utilities & Tool",
                "parent_id" => 0,
                "link" => "#",
                "icon" => "<i class='material-icons'>bookmark_border</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 124,
                "menu_name" => "User flow",
                "parent_id" => 190,
                "link" => "route-history-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 144,
                "menu_name" => "Inventory Flow",
                "parent_id" => 190,
                "link" => "stock-transactions-report",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),

            array(
                "id" => 177,
                "menu_name" => "Audit report",
                "parent_id" => 190,
                "link" => "audit-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 123,
                "menu_name" => "Delete report",
                "parent_id" => 190,
                "link" => "delete-report",
                "icon" => "<i class='material-icons'>timeline</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 40,
                "menu_name" => "Item enroll to DC",
                "parent_id" => 1,
                "link" => "branch-items",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "promoter" => 0,
                "worker" => 0,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 156,
                "menu_name" => "Request",
                "parent_id" => 0,
                "link" => "#",
                "icon" => "<i class='material-icons'>edit_attributes</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


//            array(
//                "id" => 93,
//                "menu_name" => "Requisition",
//                "parent_id" => 0,
//                "link" => "recognition",
//                "icon" => "<i class='material-icons'>playlist_add_check</i>",
//                "active" => 1,
//                "menu_type" => "multiple",
//                "admin" => 1,
//                "promoter" => 0,
//                "worker" => 1,
//                "system_designer" => 1
//            ),
//            array(
//                "id" => 110,
//                "menu_name" => "Requisition voucher",
//                "parent_id" => 93,
//                "link" => "recognition/sale_recognition",
//                "icon" => "<i class='material-icons'>playlist_add_check</i>",
//                "active" => 1,
//                "menu_type" => "single",
//                "admin" => 1,
//                "promoter" => 0,
//                "worker" => 1,
//                "system_designer" => 1
//            ),
            array(
                "id" => 111,
                "menu_name" => "Stock in voucher",
                "parent_id" => 93,
                "link" => "requisition/stock-in",
                "icon" => "<i class='material-icons'>playlist_add_check</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),
            array(
                "id" => 143,
                "menu_name" => "Draft stock in voucher",
                "parent_id" => 93,
                "link" => "requisition/stock-in-draft",
                "icon" => "<i class='material-icons'>playlist_add_check</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),


            array(
                "id" => 112,
                "menu_name" => "Stock out voucher",
                "parent_id" => 93,
                "link" => "requisition/stock-out",
                "icon" => "<i class='material-icons'>playlist_add_check</i>",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 1,
                "promoter" => 0,
                "worker" => 1,
                "system_designer" => 1,
                "side_bar_view" => 1
            ),



            array(
                "id" => 1,
                "menu_name" => "System",
                "parent_id" => 0,
                "link" => "",
                "icon" => "<i class='material-icons'>settings_applications</i>",
                "active" => 1,
                "menu_type" => "multiple",
                "system_designer" => 1,
                "system_admin" => 1,
                "admin" => 1,
                "teacher" => 1,
                "student" => 1,
                "side_bar_view" => 1

            )

        );

        $list = array_merge($top_menus,$list);
        $remove_list = array();

        $setting_instance->update_branch_types_property();
        $setting_instance->update_required_document_property();
        $setting_instance->update_pos_property();

        foreach ($setting_instance->branch_types as $branch_type => $value){
            if (!$value){
                $index = $array_instance->index_number_in_array($list,"link","branches/".$branch_type);
                if (strlen($index)) {
                    $remove_list[] = $index;
                }
            }

        }

        foreach ($setting_instance->required_documents as $document_type => $type_options){
            foreach ($type_options as $key => $value){
                if (!$value){

                    $index = $array_instance->index_number_in_array($list,"link","$document_type/".$key);
                    if (strlen($index)){
                        $remove_list[] = $index;
                    }

                }
            }


        }

        /// manufacture template remove if documents off
        if (!$setting_instance->is_manufacture_switch_on()){
            $index = $array_instance->index_number_in_array($list,"link","manufacture-templates");
            if (strlen($index)){
                $remove_list[] = $index;
            }
        }

        if (!$setting_instance->pos){
            $index = $array_instance->index_number_in_array($list,"link","pos");
            if (strlen($index)){
                $remove_list[] = $index;
            }
        }

        if (!$setting_instance->engagement){
            $index = $array_instance->index_number_in_array($list,"link","engagement");
            if (strlen($index)){
                $remove_list[] = $index;
            }
        }
        if (!$setting_instance->doctor_and_patient){
            $index = $array_instance->index_number_in_array($list,"link","handlers/doctor");
            if (strlen($index)){
                $remove_list[] = $index;
            }
        }



        foreach ($remove_list as $index){
            unset($list[$index]);
        }
        $list = array_values($list);


        return $list;
    }

    function is_link_permitted($url,$menus=array()){
        $result = false;
        if (!$menus){
            $menus = $this->menus();
        }
        $link_info = (new ArrayAction())->filter_in_array( $menus,array('link' => $url),false );
        if ($link_info){
            $result = true;
            if ($this->assistant->client->logged_user_type() == 'admin'){
                $access = new Access($this->assistant->crud->connection);
                $access->update_properties($this->assistant->client->logged_user_id(),'access_menu','admin',$link_info['id']);

                if ($access->active == 0){
                    $result = false;
                }
            }

        }
        return $result;
    }
    function estimated_access_menus($type){
        $menus = $this->menus();
        $array_instance = new ArrayAction();
        $search_array = array(
            $type => 1,
            "active" => 1
        );
        $filter = $array_instance->filter_in_array($menus,$search_array);
        if ($filter){
            $filter = $array_instance->filter_in_array($filter,array(
                "id" => 1
            ),true,true);
            return $filter;
        }
        else{
            return array();
        }
    }
    function estimated_menus($type){
        $array_instance = new ArrayAction();
        $menus = $this->menus();
        $search_array = array(
            $type => 1,
            "active" => 1
        );
        $filter = $array_instance->filter_in_array($menus,$search_array);
        if ($filter){
            return $filter;
        }
        else{
            return array();
        }
    }
    function main_menus(){
        $menus = array();
        $id_generator_instance = new IdInformation();
        if (isset($_SESSION['logged_user_id'])){
            $logged_user_id = $_SESSION['logged_user_id'];
            if ($logged_user_id){
                $id_type = $id_generator_instance->id_type_name($logged_user_id);
                $menus = $this->estimated_menus($id_type);
            }
        }
        else{
            $menus = $this->menus();
        }


        $return_object = array(
            "find_data" => $menus
        );
        return $return_object;
    }
}
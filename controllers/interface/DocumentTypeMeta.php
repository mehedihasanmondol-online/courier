<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 12:28 PM
 */

trait DocumentTypeMetaTrait
{
    public $name = "";
    public $label = "";
    public $id = 0;
    public $options = array();
    public $switches = array();

    public function set_meta($name,$id,$label)
    {
        $this->name = $name;
        $this->id = $id;
        $this->label = $label;
    }

    public function add_option($name,$id,$label,$options=array(),$switches = array()){

         $option = array(
            "name" => $name,
            "id" => $id,
            "label" => $label,
            "options" => $options,
            "switches" => $switches,
         );


        $this->options[] = $option;
    }

    public function get_meta(){
        return get_object_vars($this);
    }


}
trait DocumentElementMetaTrait{
    use DocumentTypeMetaTrait;
    public $account_selection_type = "accounts_head";

    public function add_element($name,$id,$accounts_selection_type="accounts_head"){

        $option = array(
            "name" => $name,
            "id" => $id,
            "accounts_selection_type" => $accounts_selection_type,
        );


        $this->options[] = $option;
    }

}


interface DocumentTypeMeta{
    public function __construct();

    function set_document_meta($name,$id,$label);
    function add_document_option($name,$id,$label,$options=array());
}

interface DocumentElementMeta{
    public function __construct();
    function set_document_meta($name,$id);
    function add_document_option($name,$id);
}


class DocumentTypeOptionMetaCreator{
    public $id = "";
    public $name = "";
    public $parent_id = "";
    public $label = "";
    public function __construct($name,$id,$parent_id,$label)
    {
        $this->id = $id;
        $this->name = $name;
        $this->parent_id = $parent_id;
        $this->label = $label;
    }

    public function get_meta(){
        return get_object_vars($this);
    }

}

class DocumentElementMetaCreator{
    public $id = "";
    public $name = "";
    public $parent_id = "";
    public $grand_parent_id = "";
    public function __construct($name,$id,$parent_id,$grand_parent_id)
    {
        $this->id = $id;
        $this->name = $name;
        $this->parent_id = $parent_id;
        $this->grand_parent_id = $grand_parent_id;
    }

    public function get_meta(){
        return get_object_vars($this);
    }

}


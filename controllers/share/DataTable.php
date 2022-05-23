<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/13/2021
 * Time: 1:45 PM
 */

class DataTable
{
    public $draw = 0;
    public $recordsTotal = 0;
    public $recordsFiltered = 0;
    public $filtered_rows = array();
    public $search_fields = array();
    public $order_fields = array();
    public $skip = 0;
    public $limit = 10;
    public $search_keyword = "";

    public $request_columns_fields = array();
    public $request_order_fields = array();

    public $table_name = "";

    public $like_sql = "";
    public $order_sql = "";
    public $sql_bind_data = array();

    public $assistant;
    public function __construct($table_name)
    {
        $this->table_name = $table_name;
        $this->assistant = new CommonAssistant();
        $this->skip = $_REQUEST['start'] ?? $this->skip;
        $this->limit = $_REQUEST['length'] ?? $this->limit;
        $search = $_REQUEST['search'] ?? array();
        $this->search_keyword = $search['value'] ?? '';
        $this->request_columns_fields = $_REQUEST['columns'] ?? array();
        $this->request_order_fields = $_REQUEST['order'] ?? array();

        foreach ($this->request_columns_fields as $index => $column){
            if ($column['searchable'] == 'false'){
                unset($this->request_columns_fields[$index]);
            }
        }
        $this->request_columns_fields = array_values($this->request_columns_fields);

        foreach ($this->request_columns_fields as $column){
            if ($column['data']){
                if ($column['searchable']){
                    $this->search_fields[$column['data']] = array(
                        "bind_key" => ":".$column['data'],
                        "column" => $table_name.".".$column['data']
                    );
                }

            }

        }

        foreach ($this->request_order_fields as $i => $column) {
            $column_name = "";
            if (count($this->request_columns_fields) == count($this->request_order_fields)) {
                $column_name = $this->request_columns_fields[$i]['data'];
            } else {
                $j = $column['column'];
                $column_name = $this->request_columns_fields[$j]['data'];
            }

            if ($column_name) {
                $this->order_fields[$column_name] = array(
                    "direction" => $column['dir'],
                    "column" => $table_name.".".$column_name
                );
            }

        }
    }

    public function column_update($column_key,$column,$direction=0){
        if (isset($this->search_fields[$column_key])){
            $this->search_fields[$column_key]['column'] = $column;
        }
        else{
            throw new Exception($column_key." search key not found");
        }

        if (isset($this->order_fields[$column_key])){
            $this->order_fields[$column_key]['column'] = $column;
            if ($direction){
                $this->order_fields[$column_key]['direction'] = $direction;
            }
        }


    }

    public function sql_generate(){
        $or_binds = array();
        $order_binds = array();
        foreach ($this->search_fields as $field){
            $or_binds[] = $field['column']." like ".$field['bind_key'];
            $this->sql_bind_data[$field['bind_key']] = "%".$this->search_keyword."%";
        }
        $this->like_sql = "(".join(" or ",$or_binds).")";

        foreach ($this->order_fields as $field){
            $order_binds[] = $field['column']." ".$field['direction'];
        }
        if ($order_binds){
            $this->order_sql = " order by ".join(",",$order_binds);
        }


    }
    public function is_column_exist($column){
        return (new ArrayAction())->query_in_array($this->request_columns_fields,array("data" => $column));
    }

    public function get_formatted_data($sql,$sql_bind_data,$columns){
        $this->recordsTotal = $this->assistant->crud->data_counter($this->table_name,$sql,$sql_bind_data);
        $this->recordsTotal = intval($this->recordsTotal);
        $this->recordsFiltered = intval($this->recordsTotal);
        $sql .= " limit $this->skip,$this->limit";

        $this->filtered_rows = $this->assistant->crud->retriever($this->table_name,$columns,$sql,$sql_bind_data,true);

        return array(
            'draw' => $this->draw,
            'recordsTotal' => $this->recordsTotal,
            'recordsFiltered' => $this->recordsFiltered,
            'data' => $this->filtered_rows,
        );
    }
}
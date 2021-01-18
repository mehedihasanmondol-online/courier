<?php
    require_once(project_root."controllers/packages/vendor/autoload.php");

    /* A wrapper to do organise item names & prices into columns */
    class item
    {
        private $name;
        private $price;
        private $dollarSign;
        private $width;

        public function __construct($name = '', $price = '', $dollarSign = false,$width=48)
        {
            $this->name = $name;
            $this->price = $price;
            $this->dollarSign = $dollarSign;
            $this->width = $width;
        }

        public function getAsString($width = 48)
        {
            $rightCols = 14;
            $leftCols = $width - $rightCols;
//            if ($this->dollarSign) {
//                $leftCols = $leftCols / 2 - $rightCols / 2;
//            }
            $left = str_pad($this->name, $leftCols);

            $sign = ($this->dollarSign ? '$ ' : '');
            $right = str_pad($sign . $this->price, $rightCols, ' ', STR_PAD_LEFT);
            return "$left$right\n";
        }

        public function __toString()
        {
            $size = 32;
            if ($this->width >= 80){
                $size = 48;
            }
            return $this->getAsString($size);
        }

    }

    class TableRowMaker{
        public $row_model = array();

        function __construct($model=array())
        {
            $default_model = array(
                "name" => array(
                    "width" => 36,
                    "pad_align" => STR_PAD_RIGHT
                ),
                "price" => array(
                    "width" => 12,
                    "pad_align" => STR_PAD_LEFT
                ),

            );
            $model = array_merge($default_model,$model);
            $this->row_model = $model;
        }

        function item($model){
    //            $example_model = array(
    //                "name" => "Example item 1",
    //                "price" => "100 $"
    //            );

            $lines = array();

            // find out name lines

            $name_lines = array();
            if (isset($model['name'])){
                $name_key = "name";
                $name_value = $model['name'];
                $words_of_value = explode(" ",$name_value);

                $left_word = $words_of_value;
                $max_width = $this->row_model[$name_key]['width'];
                while (true){
                    $line_words = array();
                    foreach ($left_word as $word){
                        $next_string = join(" ",array_merge($line_words,array($word)));
                        if (strlen($next_string) <= $max_width){
                            $line_words[] = $word;
                            /// delete this array item into left array
                            array_shift($left_word);
                        }
                        else{
                            break;
                        }

                    }
                    $name_lines[] = join(" ",$line_words);

                    if (!$left_word){
                        break;
                    }

                }

            }
            foreach ($name_lines as $index => $text){

                $this_line_data = "";
                foreach ($model as $key => $value){
                    $max_width = $this->row_model[$key]['width'];
                    $align = $this->row_model[$key]['pad_align'];
                    if (!$index){
                        if ($key == "name"){
                            $this_line_data .= str_pad($text,$max_width," ",$align);
                        }
                        else{
                            $this_line_data .= str_pad($value,$max_width," ",$align);
                        }
                    }
                    else{
                        if ($key == "name"){
                            $this_line_data .= str_pad($text,$max_width," ",$align);
                        }
                        else{
                            $this_line_data .= str_pad("",$max_width," ",$align);
                        }
                    }
                }
                $lines[] = $this_line_data;


            }

            return $lines;
        }
        function devider_line($line_symbol="-",$width=48){
            if ($width >= 80){
                $width = 48;
            }
            else{
                $width = 32;
            }

            return str_pad("",$width,$line_symbol);
        }
    }
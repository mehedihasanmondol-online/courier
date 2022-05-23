<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:02 AM
 */

class ManufactureType implements DocumentTypeMeta
{
    use DocumentTypeMetaTrait;
    public function __construct()
    {
        $this->set_document_meta("Manufacture",4,"manufacture");

        $this->add_document_option("Raw to finish goods",14,"raw_to_finish_goods",( new RawToFinishGoodsOption())->options,(new RawToFinishGoodsOptionSwitch())->switch_list());
        $this->add_document_option("Raw to Pipeline",40,"raw_to_pipeline",(new RawToPipeLineOption())->options,(new RawToPipeLIneOptionSwitch())->switch_list());
        $this->add_document_option("Pipeline to Finish goods",41,"pipeline_to_finish_goods",(new PipeLineToFinishGoodsOption())->options,(new PipeLineToFinishGoodsOptionSwitch())->switch_list());
    }

    function set_document_meta($name, $id,$label)
    {
        // TODO: Implement set_document_meta() method.
        $this->set_meta($name,$id,$label);
    }

    function add_document_option($name, $id,$label,$options=array(),$switches=array())
    {
        // TODO: Implement add_document_option() method.
        $this->add_option($name,$id,$label,$options,$switches);
    }
}
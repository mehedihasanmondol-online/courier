<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/13/2021
 * Time: 5:23 PM
 */

trait SupportImageActionTrait
{

    public function save_images(){
        $debugger = new Debugger();
        $file_instance = new FileAction();
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $time = $this->assistant->time->current_time_stamp();
        //upload document proof image
        $upload_image = $file_instance->multiple_image_uploader("image","document proof");
        if ($upload_image->status){
            $upload_data = $upload_image->data;
            foreach ($upload_data as $image){
                $support_image_instance->image = $image['file_path'];
                $support_image_instance->support_id = $this->document_id;
                $support_image_instance->time = $time;
                $support_image_instance->active = 1;
                $support_image_instance->create();
            }
        }
        else{
            $debugger->merge_issues_from_other($upload_image);
        }


        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/17/2022
 * Time: 5:33 PM
 */

class GenerateSystemdFiles
{
    public $assistant;

    public function __construct($connection = null)
    {

        $this->assistant = new CommonAssistant($connection);


    }

    public function generate(){
        $debugger = new Debugger();

        try{
            $path = PROJECT_ROOT."static/system/systemd-script";
            $file_instance = new FileAction();
            $file_instance->folder_maker("static/system/systemd-script/generated");

            $files = array_values(array_diff(scandir($path), array('.', '..','generated')));
            $domain = $this->assistant->client->main_domain();
            $search_keyword = 'domain.com';
            foreach ($files as $file){
                $generated_content = str_replace($search_keyword,$domain,file_get_contents($path."/".$file));
                $new_file = fopen($path."/generated/".$domain."-".$file, "w");
                fwrite($new_file, $generated_content);
                fclose($new_file);
            }

            $debugger->status = 1;
            $debugger->add_message('Systemd files generated');

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }
}
<?php
    require_once "../define.php";

    if ($_SERVER['SERVER_NAME'] != "localhost"){
        $https = $software_info['https'];
        if ($https){
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
            if ($protocol == "http"){
                $https_url = "https". "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
                header("location:$https_url");
                die();
            }
        }
    }
    require_once "main-index.php";

?>

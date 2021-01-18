<?php

$software_title = "";
$software_favicon = "";
require_once "define.php";
require_once(project_root."controllers/packages/vendor/autoload.php");
$info = new retrieve();
$software_info = $info->software_info(false,false,array(),false,true);

$software_title = $software_info['title'];
$software_favicon = $software_info['favicon'];
if ($_SERVER['SERVER_NAME'] != "localhost"){
    $https = $software_info['https'];
    if ($https){
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
        if ($protocol == "http"){
            $https_url = "https". "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
            header("location:$https_url");
        }
    }
}


?>

<!doctype html>
<html lang=" en" data-ng-app="heeshab">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="initial-scale=1.0,maximum-scale=2.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Remove Tap Highlight on Windows Phone IE -->
    <meta name="msapplication-tap-highlight" content="no"/>
    <title><?php echo $software_title ?></title>
    <base href="<?php echo project_base;?>"/>
    <link rel="icon" href="<?php echo $software_favicon ?>">

    <link href='http://fonts.googleapis.com/css?family=Roboto:300,400,500' rel='stylesheet' type='text/css'>

    <!-- uikit -->
    <link rel="stylesheet" href="static/app/bower_components/uikit/css/uikit.almost-flat.min.css"/>

    <!-- altair admin error page -->
    <link rel="stylesheet" href="static/app/assets/css/error_page.min.css" />
</head>
<body class="error_page">

    <div class="error_page_header">
        <div class="uk-width-8-10 uk-container-center">
            Unregister domain!
        </div>
    </div>
    <div class="error_page_content">
        <div class="uk-width-8-10 uk-container-center">
            <p class="heading_b">Page not found</p>
            <p class="uk-text-large">
                The requested URL <span class="uk-text-muted">/some_url</span> was not found on this server.
            </p>
<!--            <a href="#" onclick="history.go(-1);return false;">Go back to previous page</a>-->
        </div>
    </div>

    <script>
        // check for theme
        if (typeof(Storage) !== "undefined") {
            var root = document.getElementsByTagName( 'html' )[0],
                theme = localStorage.getItem("altair_theme");
            if(theme == 'app_theme_dark' || root.classList.contains('app_theme_dark')) {
                root.className += ' app_theme_dark';
            }
        }
    </script>

</body>
</html>
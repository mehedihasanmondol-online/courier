<?php
    require_once "../define.php";
    $protocol = $common->site_protocol();
    $main_domain = $common->main_domain();
    $app_sub_domain = $common->app_sub_domain();
    $root_path = $protocol.'://'.$main_domain.'/';
    $referrer = "";
    if (isset($_REQUEST['referrer'])){
        $referrer = $_REQUEST['referrer'];
    }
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

    $label = $_REQUEST['page_label'];
    $page_info = $retriever->dynamic_page_info($label,true);
    $page_title = "Page not found";
    $page_description = "";
    if ($page_info){
        $page_title = $page_info['title'];
        $page_description = $page_info['description'];
    }

?>
<!doctype html>
<!--[if lte IE 9]> <html class="lte-ie9" lang="en"> <![endif]-->
<!--[if gt IE 9]><!--> <html lang="en" data-ng-app="other" > <!--<![endif]-->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Remove Tap Highlight on Windows Phone IE -->
    <meta name="msapplication-tap-highlight" content="no"/>
    <base href="<?php echo project_base;?>"/>
    <link rel="icon" type="image/png" href="<?php echo $root_path.$software_info['favicon']?>">
    <link rel="icon" type="image/png" href="<?php echo $root_path.$software_info['favicon']?>">

    <title><?php echo $page_title ?></title>

    <!-- uikit -->
    <link rel="stylesheet" href="bower_components/uikit/css/uikit.almost-flat.min.css" media="all">
    <link rel="stylesheet" href="../static/app/assets/css/login_page.min.css" media="all">
    <!-- altair landing page -->
    <link rel="stylesheet" href="assets/js/plugins/selectize.js-master/dist/css/selectize.css" media="all">
    <link rel="stylesheet" href="assets/css/main.css" media="all">


    <!-- matchMedia polyfill for testing media queries in JS -->
    <!--[if lte IE 9]>
        <script type="text/javascript" src="bower_components/matchMedia/matchMedia.js"></script>
        <script type="text/javascript" src="bower_components/matchMedia/matchMedia.addListener.js"></script>
    <![endif]-->
    <meta property="og:url"           content="<?php echo $protocol.'://'.$main_domain.'/about/page/'.$label ?>" />
    <meta property="og:type"          content="website" />
    <meta property="og:title"         content="<?php echo $page_title;?>" />
    <meta property="og:description"   content="<?php echo $page_description;?>"/>
    <meta property="og:image"         content="<?php echo $root_path. $software_info['about_page_seo']['image']?>" />
    <meta name="description" content="<?php echo $page_description?>">
    <meta name="keywords" content="<?php echo '';?>">

</head>
<body data-ng-controller="home" class="registration-page">
    <!-- navigation -->
    <header id="header_main">
        <nav class="uk-navbar">
            <div class="uk-container uk-container-center">
                <a href="/" class="uk-navbar-brand">
                    <img src="<?php echo $root_path.$software_info['about_page_banner_bg']?>" alt="" width="71" height="15">
                </a>
                <a href="/home" class="md-btn md-btn-flat-success uk-navbar-flip header_cta uk-margin-left"> <i class="material-icons">keyboard_backspace</i> Back to home</a>

            </div>
        </nav>
    </header>
    <div id="mobile_navigation" class="uk-offcanvas">
        <div class="uk-offcanvas-bar">


        </div>
    </div>
    <div id="page_content " class="md-bg-blue-grey-50">
        <div id="page_content_inner" class="uk-container uk-container-center ">
            <?php

                if ($page_info){
                echo $page_info['content'];
            ?>

            <?php } else{?>
                <h1 class="uk-text-center">Page not found!</h1>

            <?php }?>

        </div>
    </div>
    <!-- message box error -->
    <div class="md-card message-box" >
        <i class="material-icons message-box-close md-icon">close</i>
        <div class="md-card-content">

        </div>
    </div>
    <!-- google web fonts -->
    <script>
        WebFontConfig = {
            google: {
                families: [
                    'Source+Code+Pro:400,700:latin',
                    'Roboto:300,400,500,700,400italic:latin'
                ]
            }
        };
        (function() {
            var wf = document.createElement('script');
            wf.src = ('https:' == document.location.protocol ? 'https' : 'http') +
                    '://ajax.googleapis.com/ajax/libs/webfont/1/webfont.js';
            wf.type = 'text/javascript';
            wf.async = 'true';
            var s = document.getElementsByTagName('script')[0];
            s.parentNode.insertBefore(wf, s);
        })();
    </script>

    <!-- common functions -->
    <script src="../static/app/assets/js/common.min.js"></script>
    <script src="assets/js/common-too.js"></script>

    <!-- altair common functions/helpers -->
    <script src="assets/js/altair_lp_common.js"></script>

</body>
</html>
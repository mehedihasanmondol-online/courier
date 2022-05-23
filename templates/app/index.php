<?php
    $software_title = "";
    $software_favicon = "";
    require_once(PROJECT_ROOT."controllers/packages/vendor/autoload.php");
    $request_page = $_SERVER['REQUEST_URI'];
    $request_page = trim($request_page,"/");
    $explode_page = explode("/",$request_page);
    $root_page = $explode_page[0];
    $info = $retriever;
    $protocol = $common->site_protocol();
    $main_domain = $common->main_domain();
    $app_sub_domain = $common->app_sub_domain();
    $sub_domain = $common->sub_domain();

    $software_info = $info->software_info();
    $software_title = $software_info['title'];
    $software_favicon = $software_info['favicon'];
    $user_settings = $info->settings_by_controller();
    $software_offline_switch = $user_settings['offline']['active'];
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


    $server_name = $_SERVER['SERVER_NAME'];
    /// is unlogged user redirect login page
    $logged_user_id = $common->logged_user_id();

    if (!$common->is_public_page($_SERVER['REQUEST_URI'])){
        if (!$logged_user_id){
            $location = $protocol."://".$main_domain."/login";
            header("location:$location");
            die();
        }

    }

    $browser_name = $common->getBrowser()['name'];
    $compress = 1;
    $local_servers = array(
        "courier-localhost.com",
        "localhost",
    );
//    if (strlen($common->index_number_in_list($local_servers,$server_name)) and $browser_name == "Mozilla Firefox"){


    if (strlen($common->index_number_in_list($local_servers,$server_name)) and strtolower($protocol) != "https"){
        $compress = 0;
    }
    $sub_domain_software_info = array();

//    $compress = 0;
?>

<!doctype html>
<html lang=" en" data-ng-app="heeshab">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="initial-scale=1.0,maximum-scale=2.0">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <!-- Remove Tap Highlight on Windows Phone IE -->
        <meta name="msapplication-tap-highlight" content="no"/>
        <meta name="theme-color" content="#2196f3"/>
        <title><?php echo $software_title ?></title>
        <base href="<?php echo PROJECT_BASE;?>"/>
        <link rel="icon" href="<?php echo $software_favicon ?>">
        <link rel="apple-touch-icon" href="static/app/assets/icons/courier/icon-192x192.png">
        <style>
            #header_main .sSwitch .sSwitchIcon, #header_main .sSwitch .sSwitchIcon::before, #header_main .sSwitch .sSwitchIcon::after {
                background: #3a2929;
            }
            #header_main {
                background: white;
            }
            #header_main * {
                color: #444;
            }
            @media (max-width: 767px) {
                .uk-visible-medium {
                    display: none !important;
                }
                .uk-visible-large {
                    display: none !important;
                }
                .uk-hidden-small {
                    display: none !important;
                }
            }
            .message-box.active{
                right: 0;
                top: 52px;
            }
            .message-box {
                position: fixed;
                right: -350px;
                top: 70px;
                width: 350px;
                transition: right 0.3s;
                z-index: 99999;
            }
            .message-box .md-card-content{
                overflow: auto;
            }
            .material-icons.message-box-close {
                position: absolute;
                right: 20px;
                top: 9px;
            }

            @media only screen and (max-width: 767px) {
                .left-margin-remove-small {
                    margin-left: 0px !important;
                }
                .uk-hidden-small {
                    display: none !important;
                }
            }

            .uk-float-left {
                float: left;
            }
            .initial-loading span {
                font-size: 18px;
                margin-top: 15px;
                display: inline-block;
            }
            .initial-loading h1 {
                margin: 0px;
            }
            .brand-color-red{
                background: #FE0000 !important;
                color:white !important;
            }
            .brand-color-yellow{
                background: #FEF200 !important;
            }
            .brand-color-black{
                background: #000000 !important;
                color:white !important
            }

            .brand-text-color-red{
                color: #FE0000 !important;
            }
            .brand-text-color-yellow{
                color: #FEF200 !important;
            }
            .brand-text-color-black{
                color: #000000 !important;
            }




        </style>

        <?php if ($compress):?>
        <style class="consider">
            html{font:400 14px/20px "Helvetica Neue", Helvetica, Arial, sans-serif;text-size-adjust:100%;background:rgb(236, 236, 236);color:rgb(68, 68, 68);height:100%;overflow:hidden auto;}body{margin:0px;min-height:100%;font:400 14px/1.42857 Roboto, sans-serif;padding-top:48px;box-sizing:border-box;}article, aside, details, figcaption, figure, footer, header, main, nav, section, summary{display:block;}#header_main{background:rgb(25, 118, 210);box-shadow:rgba(0, 0, 0, 0.16) 0px 3px 6px, rgba(0, 0, 0, 0.23) 0px 3px 6px;padding:0px 25px;height:48px;left:0px;position:fixed;right:0px;top:0px;z-index:1104;}#header_main, #page_content, #top_bar{will-change:margin;transition:margin 280ms ease 0s;}.sidebar_main_open #header_main, .sidebar_main_open #page_content, .sidebar_main_open #top_bar{margin-left:240px;}.disable_transitions #header_main, .disable_transitions #header_main .sSwitch .sSwitchIcon, .disable_transitions #header_main .sSwitch .sSwitchIcon::after, .disable_transitions #header_main .sSwitch .sSwitchIcon::before, .disable_transitions #page_content, .disable_transitions #sidebar_main, .disable_transitions #top_bar{transition:none 0s ease 0s !important;}.uk-navbar{background:rgb(245, 245, 245);color:rgb(68, 68, 68);border:1px solid rgba(0, 0, 0, 0.06);border-radius:4px;}#header_main .uk-navbar{border:none;background:0px 0px;}#sidebar_main{width:240px;border-right:1px solid rgba(0, 0, 0, 0.12);position:fixed;height:100%;top:0px;bottom:0px;left:0px;transform:translate3d(-240px, 0px, 0px);z-index:1204;background:rgb(255, 255, 255);transition:all 280ms cubic-bezier(0.4, 0, 0.2, 1) 0s;}#sidebar_main, #sidebar_main *, #sidebar_main ::after, #sidebar_main ::before, #sidebar_main::after, #sidebar_main::before{box-sizing:border-box;}.sidebar_main_open #sidebar_main{transform:translate3d(0px, 0px, 0px);}#sidebar_main .sidebar_main_header{height:89px;border-bottom:1px solid rgba(0, 0, 0, 0.12);margin-bottom:20px;background-image:url("static/app/assets/img/sidebar_head_bg.png");background-repeat:no-repeat;background-position:0px 0px;position:relative;}#page_content_inner{padding:24px 24px 100px;}h1, h2, h3, h4, h5, h6{margin:0px 0px 15px;font-family:Roboto, "Helvetica Neue", Helvetica, Arial, sans-serif;font-weight:500;color:rgb(68, 68, 68);text-transform:none;}.uk-h1, h1{font-size:36px;line-height:42px;}

        </style>

        <?php endif ?>
        <link rel="manifest" href="manifest.json">
        <?php if ($sub_domain_software_info){?>

        <meta property="og:url"           content="<?php echo $protocol."://".$main_domain. $_SERVER['REQUEST_URI']?>" />
        <meta property="og:type"          content="website" />
        <meta property="og:title"         content="<?php echo $sub_domain_software_info['title'] ?>" />
        <meta property="og:description"   content="<?php echo strip_tags($sub_domain_software_info['share_description']) ?>" />
        <meta property="og:image"         content="<?php echo $protocol."://".$main_domain."/". $sub_domain_software_info['share_image'] ?>" />
        <?php } ?>

    </head>
    <body class="disable_transitions sidebar_main_open sidebar_main_swipe page_heading_active ((document_switch | if : 'header_double_height'))  ((logged | if : '' : '' : 'login_page login_page_v2'))" ng-controller="basic">
        <!-- main header -->
        <header id="header_main" class="uk-hidden-small">
            <div class="header_main_content">
                <nav class="uk-navbar" ng-if="nav_switch"  ng-include="'templates/app/body-parts/nav.html'" onload="nav_init()">
                    <!-- nav bar -->
                </nav>
            </div>
            <div class="header_main_search_form" ng-if="search_switch" ng-include="'templates/app/body-parts/search-bar.html'" >

            </div>
        </header><!-- main header end -->
        <!-- main sidebar -->
        <aside id="sidebar_main" class="uk-hidden-small ">
            <div class="sidebar_main_header" ng-if="main_header_switch" ng-include="'templates/app/body-parts/main-header.html'" onload="main_header_init()">
                <!-- side bar main -->
            </div>
            <div class="menu_section" ng-if="main_menu_switch" ng-include="'templates/app/body-parts/main-menu.html'" onload="main_menu_init()">
                <!-- main menu -->
            </div>

        </aside>
        <!-- main sidebar end -->

        <div id="page_content" class="left-margin-remove-small" ng-view role="main" ng-if="logged && !denied_page_switch">
            <div id="page_content_inner" class="initial-loading">
                <h1>Please wait </h1>

                <div id="load-message">
                    <div id="css-load"></div>
                    <div id="js-load"></div>
                </div>

                <div class="uk-float-left">
                    <span>processing</span>
                </div>

                <div class="uk-float-left">
                    <img class="dotted-login" src="static/app/assets/img/spinners/dotted.gif" alt="Loading image">
                </div>

            </div>
        </div>

        <div id="page_content" class="left-margin-remove-small" ng-if="!page_access && logged">
            <ng-include ng-if="denied_page_switch" src="'templates/app/pages/505.html'"></ng-include>
        </div>



<!--        <div ng-if="!logged && !denied_page_switch" >-->
<!--            <ng-include src="'templates/app/pages/login-recommend.html'" onload="login_init()"></ng-include>-->
<!--        </div>-->

        <!-- message box error -->
        <div class="md-card message-box uk-hidden-small" >
            <i class="material-icons message-box-close md-icon">close</i>
            <div class="md-card-content">

            </div>
        </div>
        <div class="footer-informer">
            <div class="content">

            </div>

        </div>

        <script type="process-template" class="process-template">
            <i class="material-icons close-button">close</i>
            <div class="download-process display-table">
                <div class="display-table-row">
                    <div class="display-table-cell display-table-cell-nowrap">{{file_name}} downloading </div>
                    <div class="display-table-cell display-table-cell-full">
                        <div class="uk-progress uk-progress-striped uk-active uk-margin-remove">
                            <div class="uk-progress-bar" style="width: 0%;"><span>0</span>%</div>
                        </div>
                    </div>

                </div>
            </div>
        </script>

        <script type="offline-symbol" class="offline-pin-symbol">
            <li class="offline-symbol"><a data-uk-tooltip="" title="Offline activated" class="user_action_icon allow-offline"><i class="material-icons md-24 md-light">offline_pin</i></a></li>
        </script>




        <?php
            echo "<script> let compress = $compress;  let offline_switch = $software_offline_switch; </script>";
        ?>
        <?php if ($compress):?>
            <script src="static/app/assets/js/index.js"></script>
            <script>
                if (compress){
                    if("serviceWorker" in navigator){
                        navigator.serviceWorker.register("sw.js")
                            .then(function (reg) {
                                console.log("Service worker registered");
                                reg.onupdatefound = () => {
                                    const installingWorker = reg.installing;
                                    installingWorker.onstatechange = () => {
                                        if (installingWorker.state === 'installed' &&
                                            navigator.serviceWorker.controller) {
                                            // Preferably, display a message asking the user to reload...
                                            Models.confirm(function () {
                                                location.reload();
                                            },"New version found, Update now. <br> <span class='uk-text-small uk-text-muted'> </span>");
                                            // reg.active.postMessage('purge_cache');
                                            // let version = 1;

                                        }
                                    };
                                };
                            }).catch(function (result) {
                            console.log("Service worker registration failed");
                            console.log(result);
                        });
                    }
                }
            </script>
        <?php else:?>
        <link rel="stylesheet" href="static/app/bower_components/uikit/css/uikit.almost-flat.min.css" media="all">
        <!-- altair admin -->
        <link rel="stylesheet" href="static/app/assets/skins/dropify/css/dropify.css" media="all">
        <link rel="stylesheet" href="static/app/assets/css/main.css" media="all">
        <!-- themes -->
        <link rel="stylesheet" href="static/app/assets/css/themes/themes_combined.min.css" media="all">
        <link rel="stylesheet" href="static/app/assets/css/login_page.min.css" media="all">
        <link rel="stylesheet" href="static/app/assets/css/print.css" >
        <link rel="stylesheet" href="static/app/assets/css/style.css" media="all" >
        <!-- common functions -->
        <script src="static/app/assets/js/angular.min.js"></script>
        <script src="static/app/assets/js/angular-route.min.js"></script>
        <script src="static/app/assets/js/angular-sanitize.min.js"></script>
        <script src="static/app/assets/js/common.min.js"></script>
        <!-- uikit functions -->
        <script src="static/app/assets/js/uikit_custom.js"></script>
        <!-- altair common functions/helpers -->
        <script src="static/app/assets/js/altair_admin_common.js"></script>
        <!-- plugins -->
        <script src="static/app/assets/js/custom/uikit_fileinput.min.js"></script>
        <script src="static/app/bower_components/dropify/dist/js/dropify.min.js"></script>
        <script src="static/app/bower_components/jquery-ui/jquery-ui.min.js"></script>


        <script src="static/app/bower_components/handlebars/handlebars.min.js"></script>
        <script src="static/app/assets/js/custom/handlebars_helpers.min.js"></script>

        <script src="static/app/assets/js/functions.js"></script>
        <script src="static/app/assets/js/custom.js"></script>
        <script src="static/app/assets/js/app.js"></script>
        <?php endif ?>
        <style class="dynamic-class"></style>
    </body>
</html>

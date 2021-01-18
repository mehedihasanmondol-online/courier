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

    <title>Digit care registration page</title>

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
    <meta property="og:url"           content="<?php echo $protocol.'://'.$main_domain.'/about' ?>" />
    <meta property="og:type"          content="website" />
    <meta property="og:title"         content="<?php echo $software_info['about_page_seo']['title']?>" />
    <meta property="og:description"   content="<?php echo $software_info['about_page_seo']['content']?>" />
    <meta property="og:image"         content="<?php echo $root_path. $software_info['about_page_seo']['image']?>" />
    <meta name="description" content="<?php echo $software_info['about_page_seo']['content']?>">
    <meta name="keywords" content="<?php echo $software_info['about_page_seo']['keywords']?>">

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
            <div class="uk-grid" data-uk-grid-margin="">
                <div class="uk-width-medium-1-10"></div>
                <div class="uk-width-medium-8-10">
                    <?php
                    $token = "";
                    if (isset($_REQUEST['token'])){
                        $token = $_REQUEST['token'];
                    }
                    $check = $common->retriever("otp_tokens","id,mobile","where token = :token and active != :active",array(
                        ":token" => $token,
                        ":active" => 2
                    ));
                    if (!$check){

                        ?>
                        <h2 class="heading_b uk-margin-bottom uk-text-center">
                            <i class="material-icons success-icon">sentiment_very_dissatisfied</i>
                            <span class="uk-display-block">
                                Invalid information
                            </span>

                        </h2>
                    <?php } else{
                        if (strlen($check['mobile']) == 10){
                            $check['mobile'] = "0".$check['mobile'];
                        }
                        ?>
                        <h2 class="heading_b uk-margin-bottom">New registration</h2>

                        <form class="uk-form-stacked new-registration-form" id="wizard_advanced_form">
                            <input type="hidden" name="otp_token" value="<?php echo $token ?>">

                            <div class="md-card uk-margin-large-bottom">
                                <div class="md-card-content">
                                    <div id="wizard_advanced">
                                        <!-- first section -->
                                        <h3>Company information</h3>
                                        <section>
                                            <div class="uk-grid" data-uk-grid-margin>

                                                <div class="uk-width-medium-1-1">
                                                    <label for="company">Company name</label>
                                                    <input class="md-input" type="text" name="company_name" id="company" required>
                                                </div>

                                                <div class="uk-width-medium-1-1" data-uk-tooltip="" title="ব্যাবসার ধরন">
                                                    <select class="business_category" name="business_category" required="">
                                                        <option value="">Business type</option>
                                                    </select>
                                                </div>
                                                <div class="uk-width-medium-1-1">
                                                    <label for="email">Email</label>
                                                    <input class="md-input" type="text" id="email" name="email"/>
                                                </div>
                                                <div class="uk-width-medium-1-1">
                                                    <label>Address</label>
                                                    <input class="md-input" name="address_line_1">
                                                </div>
                                                <div class="uk-width-medium-1-1">
                                                    <label>Reffer code</label>
                                                    <input class="md-input" type="text" name="referrer" value="<?php echo $referrer ?>"/>
                                                </div>
                                            </div>
                                        </section>

                                        <!-- second section -->
                                        <h3>Domain information</h3>
                                        <section>
                                            <div class="uk-grid " data-uk-grid-margin>
                                                <div class="uk-width-medium-1-2 uk-position-relative">
                                                    <label for="sub_domain">Your domain</label>
                                                    <input class="md-input" id="sub_domain" type="text" name="sub_domain" required>
                                                    <button class="md-btn md-btn-mini domain-check" data-ng-click="domain_check()" type="button">Check</button>
                                                </div>
                                                <div class="uk-width-medium-1-2">
                                                    <div class="uk-margin-top text-color">
                                                        <label class="">.<span class="main-domain-name"></span></label>
                                                    </div>
                                                </div>
                                                <div class="domain-error text-color uk-margin-top-remove uk-width-medium-1-1"></div>
                                            </div>


                                        </section>

                                        <!-- third section -->
                                        <h3>Login information</h3>
                                        <section>
                                            <div class="uk-grid uk-margin-large-bottom" data-uk-grid-margin>
                                                <div class="uk-width-medium-1-1">
                                                    <label for="user_name">Your name</label>
                                                    <input class="md-input" id="user_name" data-ng-keyup="form_switch($event)" data-ng-paste="form_switch($event)" data-ng-blur="form_switch($event)"  type="text" name="name" required>
                                                </div>
                                                <div class="uk-width-medium-1-1">
                                                    <label for="login_mobile">Mobile</label>
                                                    <input class="md-input" disabled id="login_mobile" type="text" value="<?php echo $check['mobile'] ?>" name="login_mobile" required>
                                                </div>
                                                <div class="uk-width-medium-1-1 password-relative">
                                                    <label for="password">Password</label>
                                                    <input class="md-input" required id="password" name="password"/>
                                                </div>
                                                <div class="uk-width-medium-1-1 password-relative">
                                                    <label for="re_password">Repeat password</label>
                                                    <input class="md-input" required id="re_password" name="re_password"/>
                                                </div>
                                                <input type="hidden" value="<?php echo $check['mobile'] ?>" name="login_mobile" required>


                                            </div>

                                        </section>

                                    </div>
                                </div>
                            </div>
                        </form>

                    <?php } ?>
                </div>
            </div>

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

    <!-- uikit functions -->
    <script src="../static/app/assets/js/uikit_custom.js"></script>
    <!-- altair common functions/helpers -->
    <script src="assets/js/altair_lp_common.js"></script>
    <script src="../static/app/assets/js/altair_admin_common.js"></script>
     <script src="../static/app/assets/js/custom/wizard_steps.min.js"></script>


    <script src="../static/app/bower_components/ion.rangeslider/js/ion.rangeSlider.min.js"></script>
    <script src="../static/app/bower_components/handlebars/handlebars.min.js"></script>
    <script src="../static/app/assets/js/pages/page_gallery.js"></script>
    <script src="../static/app/assets/js/angular.min.js"></script>
    <script src="../static/app/assets/js/functions.js"></script>
    <script src="../static/app/assets/js/pages/forms_wizard.js"></script>
    <script src="assets/js/app.js"></script>
    <script>
        // manage password field
        $(document).on("click",".password-show-button",function () {

            let password_field = $(this).closest(".password-relative").find("input");
            let current_type = password_field.attr("type");
            if (current_type === "password"){
                password_field.attr("type","text");
            } else{
                password_field.attr("type","password");
            }
        });
    </script>

</body>
</html>
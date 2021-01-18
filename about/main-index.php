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

    <title><?php echo $software_info['about_page_seo']['title']?></title>

    <!-- uikit -->
    <link rel="stylesheet" href="bower_components/uikit/css/uikit.almost-flat.min.css" media="all">
    <link rel="stylesheet" href="../static/app/assets/css/login_page.min.css" media="all">
    <!-- altair landing page -->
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
    <style>
        /*.banner{*/
        /*    background:url(../*/<?php //echo $software_info['about_page_banner_bg']; ?>/*);*/
        /*    background-size: cover;*/
        /*}*/
    </style>
</head>
<body data-ng-controller="home">
    <!-- navigation -->
    <header id="header_main">
        <nav class="uk-navbar">
            <div class="uk-container uk-container-center">
                <a href="#" class="uk-float-left" id="mobile_navigation_toggle" data-uk-offcanvas="{target:'#mobile_navigation'}"><i class="material-icons">&#xE5D2;</i></a>
                <a href="/" class="uk-navbar-brand">
                    <img src="<?php echo $root_path.$software_info['about_page_banner_bg']?>" alt="Digit care logo" width="71" height="15">
                </a>

                <a href="<?php echo $protocol.'://'.$app_sub_domain.'.'.$main_domain.'/' ?>login" class="uk-navbar-flip header_cta uk-margin-left login-button md-btn">লগিন</a>
                <a href="/" class="md-btn md-btn-success uk-navbar-flip header_cta uk-margin-left try-free">শুরু করুন</a>

                <div class="uk-navbar-flip">
                    <ul class="uk-navbar-nav" id="main_navigation">
                        <li>
                            <a href="#sect-overview">
                                হোম
                            </a>
                        </li>
                        <li>
                            <a href="#sect-features">
                                সার্ভিসমূহ
                            </a>
                        </li>
                        <li>
                            <a href="#sect-pricing">
                               খরচ
                            </a>
                        </li>
                        <li>
                            <a href="#sect-faq">
                                জিজ্ঞাসা
                            </a>
                        </li>

                        <li>
                            <a href="#sect-team">
                                সাপোর্ট
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <div id="mobile_navigation" class="uk-offcanvas">
        <div class="uk-offcanvas-bar">

            <ul>
                <li>
                    <a href="#sect-overview" data-uk-smooth-scroll="{offset: 48}">
                        <span class="menu_icon"><i class="material-icons">&#xE417;</i></span>
                        <span class="menu_title">হোম</span>
                    </a>
                </li>
                <li>
                    <a href="#sect-features" data-uk-smooth-scroll="{offset: 48}">
                        <span class="menu_icon"><i class="material-icons">&#xE896;</i></span>
                        <span class="menu_title">সার্ভিসমূহ</span>
                    </a>
                </li>

                <li>
                    <a href="#sect-pricing" data-uk-smooth-scroll="{offset: 48}">
                        <span class="menu_icon"><i class="material-icons">&#xE227;</i></span>
                        <span class="menu_title">খরচ</span>
                    </a>
                </li>
                <li>
                    <a href="#sect-faq" data-uk-smooth-scroll="{offset: 48}">
                        <span class="menu_icon"><i class="material-icons">help_outline</i></span>
                        <span class="menu_title">জিজ্ঞাসা</span>
                    </a>
                </li>

                <li>
                    <a href="#sect-team" data-uk-smooth-scroll="{offset: 48}">
                        <span class="menu_icon"><i class="material-icons">&#xE7FB;</i></span>
                        <span class="menu_title">সাপোর্ট</span>
                    </a>
                </li>
            </ul>

        </div>
    </div>
    <div id="page_content">
        <section class="banner large-padding md-bg-blue-grey-50" id="sect-overview">

            <div class="uk-grid" data-uk-grid-margin="">
                <div class="registration uk-width-medium-5-10">
                    <div class="registration-form">
                        <div class="uk-left-large-margin-medium">
                            <div class="">
                                <div class="md-card-content">
                                    <h1>
                                        <span class="uk-display-block">
                                            <?php echo $software_info['about_page_rsc']['first_line'] ?>
                                        </span>
                                        <span class="uk-display-block uk-margin-top">
                                            <?php echo $software_info['about_page_rsc']['second_line'] ?>
                                        </span>
                                    </h1>

                                    <p class="uk-margin-large-top small-size-message">
                                        <span class="uk-display-block">
                                            <?php echo $software_info['about_page_rsc']['third_line'] ?>
                                            <i class="material-icons" data-uk-tooltip="" title="<?php echo $software_info['about_page_rsc']['third_line_icon_title'] ?>"> <?php echo $software_info['about_page_rsc']['third_line_icon'] ?> </i>

                                        </span>
                                        <span class="uk-display-block">
                                            <?php echo $software_info['about_page_rsc']['fourth_line'] ?>
                                        </span>
                                    </p>
                                    <form class="otp-form" data-ng-submit="send_otp()" id="form">
                                        <div class="uk-grid" data-uk-grid-margin>
                                            <div class="uk-width-medium-1-1">
                                                <div class="uk-input-group">
                                                    <span class="uk-input-group-addon country-code">
                                                        +880
                                                    </span>
                                                    <label>মোবাইল</label>
                                                    <input class="md-input" name="mobile" required>
                                                </div>
                                            </div>

                                        </div>
                                        <div class="uk-grid" data-uk-grid-margin>
                                            <div class="uk-width-medium-5-10 uk-margin-bottom submit-button-action">
                                                <button class="md-btn md-btn-success md-btn-block" data-button-name="save" >এখনই শুরু করুন </button>
                                            </div>
                                            <div class="uk-width-medium-5-10 uk-margin-bottom charge-button-action">
                                                <a data-uk-smooth-scroll="{offset: 48}" href="#sect-pricing" class="md-btn md-btn-flat md-btn-block" >খরচের হিসাব <i class="material-icons">preview</i> </a>
                                            </div>

                                        </div>
                                    </form>

                                    <div class="otp-send-message uk-hidden">
                                        <div class="md-card md-card-danger">
                                            <div class="md-card-content">
                                                <p class="md-color-orange-800">আমরা আপনার দেওয়া মোবাইল নাম্বারে একটি রেজিস্ট্রেশন লিংক পাঠিয়েছি।</p>
                                                <p>না পেলে
                                                    <button data-ng-click="open_otp_form()" class="md-btn md-btn-flat-primary retry-button disabled">
                                                        <i class="material-icons">replay</i>
                                                        পুনরায়
                                                    </button>
                                                    চেষ্টা করুন
                                                    <span ng-if="remain_timer" class="time-remaining"> {{remain_time}}  মিনিট পর</span>
                                                </p>
                                            </div>

                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>


                </div>
                <div class="rsc uk-width-medium-5-10">
                    <div class="md-card uk-right-large-margin-medium">
                        <div class="md-card-head md-bg-grey-900 about-page-video-box">
                            <div class="uk-cover uk-position-relative uk-height-1-1 transform-origin-50" id="video_player">
                                <iframe width="300" height="301" src="about:blank" data-uk-cover frameborder="0" allowfullscreen style="max-height:100%"></iframe>
                            </div>
                        </div>
                        <div class="md-card-content">
                            <ul class="md-list md-list-addon md-list-interactive" id="video_player_playlist">
                                <?php
                                $videos = $retriever->about_page_videos();
                                foreach ($videos['find_data'] as $video){
                                    ?>
                                    <li data-video-src="<?php echo $video['source_key'] ?>">
                                        <div class="md-list-addon-element">
                                            <i class="md-list-addon-icon material-icons">&#xE037;</i>
                                        </div>
                                        <div class="md-list-content">
                                            <span class="md-list-heading"><?php echo $video['title'] ?></span>
                                            <span class="uk-text-small uk-text-muted"><?php echo $video['category'] ?></span>
                                        </div>
                                    </li>
                                <?php } ?>
                            </ul>
                        </div>
                    </div>

                </div>

            </div>
        </section>

        <section class="section attention section_dark md-bg-indigo-700">
            <div class="uk-container uk-container-center animate" data-uk-scrollspy="{cls:'uk-animation-slide-right animated',target:'> *',delay:300}">
                <h2 class="heading_a heading_light uk-text-center-medium">
                    <?php echo $software_info['about_page_attention']['big_size'];?>
                    <span class="sub-heading">
                        <?php echo $software_info['about_page_attention']['small_size'];?>
                    </span>
                </h2>
            </div>
        </section>

        <section class="section section_gallery md-bg-blue-grey-50" id="sect-features">
            <div class="uk-container uk-container-center uk-invisible" data-uk-scrollspy="{cls:'uk-animation-fade uk-invisible',delay:300,topoffset:-150}">
                <h2 class="heading_c uk-margin-medium-bottom uk-text-center-medium">
                    সার্ভিসমূহ
                </h2>
                <div data-uk-slider="{infinite:false,center:true}">
                    <div class="uk-slider-container">
                        <ul class="uk-grid uk-grid-small uk-slider uk-grid-width-medium-1-3 uk-grid-width-large-1-4" id="galleryGrid">
                            <?php
                            $features = $retriever->features();
                            foreach ($features['find_data'] as $feature){
                                ?>
                                <li>
                                    <div class="md-card">
                                        <div class="md-card-content padding-reset">
                                            <a href="#" class="custom-modal-open uk-display-block" data-image-id="<?php echo $feature['id'] ?>">
                                                <img title="Click for details" src="<?php echo $root_path.$feature['image'] ?>" alt="<?php echo $root_path.$feature['heading'] ?>">
                                            </a>
                                        </div>
                                        <div class="md-card-footer">
                                            <h4 class="md-card-footer-head heading two-line-text"><?php echo $feature['heading'] ?></h4>
                                            <p class="description three-line-text"><?php echo $feature['description'] ?></p>
                                        </div>
                                    </div>
                                </li>
                            <?php } ?>

                        </ul>
                    </div>
                    <div class="slide_navigation">
                        <a href="" class="uk-slidenav uk-slidenav-previous" data-uk-slider-item="previous"></a>
                        <a href="" class="uk-slidenav uk-slidenav-next" data-uk-slider-item="next"></a>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="sect-pricing">
            <div class="uk-container uk-container-center">
                <h2 class="heading_b uk-margin-bottom uk-text-center">
                    <?php echo $software_info['about_page_price_plan_heading'] ?>
                </h2>

                <div class="uk-grid" data-uk-grid-margin="">
                    <div class="uk-width-medium-5-10">
                        <div class="md-card">
                            <div class="md-card-content padding-reset">
                                <div class="uk-text-center sticky-element">
                                    <div class="pricing_table_price">
                                        <span class="currency">{{currency}}</span><span class="amount">{{calculate_amount}}</span><span class="period">/মাস</span>
                                    </div>
                                </div>
                                <div class="">
                                    <table class="uk-table pricing-table">
                                        <tr ng-repeat="row in price_calculation_data" data-label = "{{row.label}}">
                                            <td class="">
                                                <div class="uk-grid" data-uk-grid-margin="">
                                                    <div class="uk-width-medium-1-1">
                                                        <p ng-if="row.required" class="none-pointer-event">
                                                            <input class="label-checkbox" required="" readonly data-required-value="{{row.required}}" checked type="checkbox" name="{{row.label}}" id="{{row.label}}"  />
                                                            <label for="{{row.label}}" class="inline-label">{{row.name}}</label>
                                                        </p>
                                                        <p ng-if="!row.required">
                                                            <input class="label-checkbox" data-required-value="{{row.required}}" type="checkbox" name="{{row.label}}" id="{{row.label}}"  />
                                                            <label for="{{row.label}}" class="inline-label">{{row.name}}</label>
                                                        </p>

                                                    </div>
                                                    <div class="uk-width-medium-7-10 range-slider-area" ng-if="row.range">
                                                        <input type="text" class="ion-slider" name="{{row.label}}" data-min="{{row.range.min}}" data-max="{{row.range.max}}" data-from="{{row.range.from}}" />
                                                        <span class="uk-form-help-block"></span>
                                                    </div>
                                                    <div class="uk-width-medium-3-10 range-input-area" ng-if="row.range">
                                                        <label>Enter number</label>
                                                        <input class="md-input range-input">
                                                    </div>


                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="uk-text-center border-none">
                                                <a data-uk-smooth-scroll="{offset: 48}" href="#sect-overview" class="md-btn md-btn-warning font-size-18" data-ng-click="focus_otp()">এখনই শুরু করুন</a>
                                            </td>
                                        </tr>

                                    </table>
                                </div>

                            </div>
                        </div>

                    </div>
                    <div class="uk-width-medium-5-10">
                        <div class="md-card">
                            <div class="md-card-content">
                                <table class="uk-table custom-pricing-table">
                                    <tr>
                                        <td class="border-none">
                                            <img src="<?php echo $root_path.$software_info['about_page_custom_price_logo']?>" alt="Custom price image">
                                            <h3 class="uk-accordion-title uk-text-center uk-margin-top">
                                                এক্সপার্টের সাথে মিটিং বুক করুন
                                            </h3>
                                            <form class="appointment-form" data-ng-submit="submit_appointment()">
                                                <div class="uk-grid" data-uk-grid-margin="">
                                                    <div class="uk-width-medium-1-1 uk-margin-top">
                                                        <label>আপনার নাম</label>
                                                        <input type="text" class="md-input" name="name">
                                                    </div>
                                                    <div class="uk-width-medium-1-1">
                                                        <label>ফোন</label>
                                                        <input type="text" class="md-input" name="mobile">
                                                    </div>
                                                    <div class="uk-width-medium-1-1">
                                                        <label>প্রতিষ্ঠানের নাম</label>
                                                        <input type="text" class="md-input" name="company_name">
                                                    </div>
                                                    <div class="uk-width-medium-1-1">
                                                        <label>ঠিকানা</label>
                                                        <input type="text" class="md-input" name="address">
                                                    </div>
                                                    <div class="uk-width-medium-1-1">
                                                        <label>আপনার সুবিধাজনক সময় কি?</label>
                                                        <div class="uk-grid uk-margin-top" data-uk-grid-margin="">
                                                            <div class="uk-width-medium-3-10">
                                                                <label for="apoint_date">তারিখ</label>
                                                                <input value="<?php echo date('Y-m-d');?>" class="md-input" required type="text" id="apoint_date" name="date" data-uk-datepicker="{format:'YYYY-MM-DD'}">
                                                            </div>
                                                            <div class="uk-width-medium-7-10">
                                                                <span class="icheck-inline">
                                                                    <input type="radio" checked required name="schedule_1" id="schedule_1" data-md-icheck />
                                                                    <label for="schedule_1" class="inline-label">সকাল ১০ টা খেকে দুপুর ১২</label>
                                                                </span>
                                                                <span class="icheck-inline">
                                                                    <input type="radio" required name="schedule_1" id="schedule_2" data-md-icheck />
                                                                    <label for="schedule_2" class="inline-label">দুপুর ৩ টা থেকে বিকেল ৫ টা</label>
                                                                </span>
                                                            </div>


                                                        </div>
                                                    </div>
                                                    <div class="uk-width-medium-1-1 uk-text-center uk-margin-top">
                                                        <div class="recaptcha-area" ng-if="recaptcha_switch">
                                                            <div class="g-recaptcha" id="recaptcha_element" data-sitekey="{{site_key}}"></div>
                                                        </div>
                                                    </div>
                                                    <div class="uk-width-medium-1-1 uk-text-center">
                                                        <button class="md-btn md-btn-danger uk-margin-top font-size-18">মিটিং বুক করুন</button>
                                                    </div>


                                                </div>
                                            </form>
                                            <div class="uk-alert uk-alert-success appointment-alert uk-hidden" data-uk-alert>
                                                আপনার আ্যপয়েন্টমেন্টটি গ্রহন করা হয়েছে।
                                            </div>
                                        </td>
                                    </tr>

                                </table>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </section>
        <hr>
        <section class="section" id="sect-faq">
            <div class="uk-container uk-container-center">
                <h2 class="heading_b uk-margin-bottom uk-text-center">
                    জিজ্ঞাসা
                </h2>
                <div class="uk-grid" data-uk-grid-margin>
                    <div class="uk-width-large-1-3 uk-invisible" data-uk-scrollspy="{cls:'uk-animation-slide-left uk-invisible',delay:400,topoffset:-100}">
                        <div class="fac-image">
                            <img src="<?php echo $root_path.$software_info['about_page_faq_image'] ?>">
                        </div>

                    </div>
                    <div class="uk-width-large-2-3 uk-invisible" data-uk-scrollspy="{cls:'uk-animation-slide-right uk-invisible',delay:800,topoffset:-100}">
                        <div class="uk-accordion" data-uk-accordion>
                            <?php
                                $qna_data = $retriever->qna();
                                $qna = $qna_data['find_data'];
                                foreach ($qna as $item){
                            ?>
                            <h3 class="uk-accordion-title"><?php echo $item['question'] ?></h3>
                            <div class="uk-accordion-content">
                                <p><?php echo $item['answer'] ?></p>
                            </div>
                            <?php } ?>

                        </div>
                    </div>
                </div>
            </div>
        </section>
        <hr>
        <section class="section md-bg-blue-grey-50" id="sect-team">
            <div class="uk-container uk-container-center uk-invisible" data-uk-scrollspy="{cls:'uk-animation-scale-up uk-invisible',delay:300,topoffset:-100}">
                <div class="uk-grid uk-margin-large-bottom">
                    <div class="uk-width-large-3-5 uk-container-center uk-text-center">
                        <h2 class="heading_b">
                            সাপোর্ট
                        </h2>
                    </div>
                </div>
                <?php
                $teams_data = $retriever->teams();
                $teams = $teams_data['find_data'];
                $designations = array();
                foreach ($teams as $member){
                    $designations[] = $member['designation_name'];
                }
                $designations = array_unique($designations);
                ?>
                <div class="uk-tab-center uk-margin-medium-bottom">
                    <ul class="uk-tab uk-tab-large" data-uk-tab="{connect:'#team_tabbed',animation: 'slide-bottom'}">
                        <?php
                        foreach ($designations as $index => $designation){
                            ?>
                            <li class="<?php if ($index == 0){?>uk-active<?php } ?>"><a href="#"><?php echo $designation?></a></li>
                        <?php } ?>
                    </ul>
                </div>
                <ul id="team_tabbed" class="uk-switcher uk-margin">
                    <?php
                    foreach ($designations as $designation){
                        ?>
                        <li>
                            <div class="uk-grid uk-grid-medium uk-grid-width-small-1-2 uk-grid-width-medium-1-3 uk-grid-width-large-1-4" data-uk-grid-margin>
                                <?php
                                $filter_keys = array(
                                    "designation_name" => $designation
                                );
                                $members = $common->filter_in_array($teams,$filter_keys,true);
                                foreach ($members as $member){
                                    ?>
                                    <div>
                                        <div class="md-card">
                                            <div class="md-card-head">
                                                <div class="uk-text-center">
                                                    <img class="md-card-head-avatar" src="<?php echo $root_path.$member['image'];?>" alt="<?php echo $member['name']; ?>"/>
                                                </div>
                                                <h3 class="md-card-head-text uk-text-center">
                                                    <?php echo $member['name']; ?>
                                                    <span class="uk-text-truncate"><?php if (isset($member[$member['display_field']])){ echo $member[$member['display_field']];} ?></span>
                                                </h3>
                                            </div>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        </li>
                    <?php } ?>

                </ul>
            </div>
        </section>

        <section class="section section_dark md-bg-blue-grey-700">
            <div class="uk-container uk-container-center">
                <div class="uk-grid" data-uk-grid-margin>
                    <div class="uk-width-medium-3-5 uk-text-center-medium">
                        Copyright &copy; <?php echo date("Y") ?> Page71.org, All rights reserved.
                    </div>
                    <div class="uk-width-medium-2-5">
                        <div class="uk-align-medium-right uk-text-center-medium">
                            <?php
                                $facebook =  $software_info['about_page_socials']['facebook'];
                                if ($facebook){
                            ?>
                                <a href="<?php echo $facebook; ?>" target="_blank" class="uk-margin-medium-right" data-uk-tooltip="{offset: 12}" title="Facebook"><i class="uk-icon-facebook uk-icon-small md-color-white"></i></a>
                            <?php } ?>

                            <?php
                            $twitter =  $software_info['about_page_socials']['twitter'];
                            if ($twitter){
                            ?>
                            <a href="<?php echo $twitter; ?>" target="_blank" class="uk-margin-medium-right" data-uk-tooltip="{offset: 12}" title="Twitter"><i class="uk-icon-twitter uk-icon-small md-color-white"></i></a>
                            <?php } ?>

                            <?php
                            $linkedin =  $software_info['about_page_socials']['linkedin'];
                            if ($linkedin){
                            ?>
                            <a href="<?php echo $twitter; ?>" target="_blank" class="uk-margin-medium-right" data-uk-tooltip="{offset: 12}" title="LinkedIn"><i class="uk-icon-linkedin uk-icon-small md-color-white"></i></a>
                            <?php } ?>

                            <?php
                            $youtube =  $software_info['about_page_socials']['youtube'];
                            if ($youtube){
                            ?>
                            <a href="<?php echo $youtube; ?>" target="_blank" class="uk-margin-medium-right" data-uk-tooltip="{offset: 12}" title="Youtube"><i class="uk-icon-youtube uk-icon-small md-color-white"></i></a>
                            <?php } ?>

                        </div>
                    </div>
                </div>
                <hr class="hr">
                <div class="footer-links">
                    <?php
                    $link_1_name = $software_info['about_page_footer_links']['link_1']['name'];
                    $link_1_link = $software_info['about_page_footer_links']['link_1']['link'];
                    if ($link_1_name){
                        ?>
                        <a href="<?php echo $link_1_link; ?>" target="_blank"><?php echo $link_1_name ?></a>
                    <?php } ?>
                    <?php
                    $link_2_name = $software_info['about_page_footer_links']['link_2']['name'];
                    $link_2_link = $software_info['about_page_footer_links']['link_2']['link'];
                    if ($link_2_name){
                        ?>
                        <a href="<?php echo $link_2_link; ?>" target="_blank"><?php echo $link_2_name ?></a>
                    <?php } ?>
                    <?php
                    $link_3_name = $software_info['about_page_footer_links']['link_3']['name'];
                    $link_3_link = $software_info['about_page_footer_links']['link_3']['link'];
                    if ($link_3_name){
                        ?>
                        <a href="<?php echo $link_3_link; ?>" target="_blank"><?php echo $link_3_name ?></a>
                    <?php } ?>
                    <?php
                    $link_4_name = $software_info['about_page_footer_links']['link_4']['name'];
                    $link_4_link = $software_info['about_page_footer_links']['link_4']['link'];
                    if ($link_4_name){
                        ?>
                        <a href="<?php echo $link_4_link; ?>" target="_blank"><?php echo $link_4_name ?></a>
                    <?php } ?>

                </div>
            </div>
        </section>
    </div>

    <div id="custom-ligthbox" class="uk-modal">
        <div class="uk-modal-dialog uk-modal-dialog-lightbox uk-modal-dialog-large uk-slidenav-position">
            <a href="" class="uk-modal-close uk-close uk-close-alt"></a>
            <div id="lightbox-content"></div>
        </div>
    </div>
    <script id="lightbox-template-content" type="text/x-handlebars-template">
        <div class="uk-grid uk-grid-collapse">
            <div class="uk-width-medium-2-3 uk-text-center">
                <div class="uk-position-relative uk-display-inline-block">
                    <img src="{{ image }}" alt="" class="custom-lightbox-image">
                    <a href="#" class="uk-slidenav uk-slidenav-contrast uk-slidenav-previous uk-hidden-touch"></a>
                    <a href="#" class="uk-slidenav uk-slidenav-contrast uk-slidenav-next uk-hidden-touch"></a>
                </div>
            </div>
            <div class="uk-width-medium-1-3">
                <div class="uk-modal-aside">
                    <article class="uk-comment">
                        <header class="uk-comment-header">
                            <h4 class="uk-comment-title">{{ heading }}</h4>
                            <div class="uk-comment-meta">{{time}}</div>
                        </header>
                        <div class="uk-comment-body">
                            <p>{{ description }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </script>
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

    <script src="../static/app/bower_components/ion.rangeslider/js/ion.rangeSlider.min.js"></script>
    <script src="../static/app/bower_components/handlebars/handlebars.min.js"></script>
    <script src="../static/app/assets/js/pages/page_gallery.js"></script>
    <script src="../static/app/assets/js/angular.min.js"></script>
    <script src="../static/app/assets/js/functions.js"></script>
    <script src="assets/js/app.js"></script>



    <script>
        $("body").on("click","form button",function () {
            $("form button").removeAttr("active");
            $(this).attr("active",true)
        });

        $("body").on("click",":reset",function () {
            setTimeout(function () {
                Models.update_inputs();
            },100)

        });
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
        page_gallery();
    </script>
    <?php
        echo $software_info['about_page_script'];
    ?>
</body>
</html>
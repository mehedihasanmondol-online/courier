
$(document).ready(function () {
    $("body").on("click","form button",function () {
        $("form button").removeAttr("active");
        $(this).attr("active",true)
    });

    $("body").on("click",":reset",function () {
        setTimeout(function () {
            Models.update_inputs();
        },100)

    });
    $(window).resize(function () {
        // Models.image_size_adjustment();
        console.log("resize");
    });
    $("body").on("click",".prevent-default",function (e) {
        e.preventDefault();

    });
    // When all resource loaded done. then <style> tag remove because sidebar menu dynamic change css is active
    $('head style.consider').remove();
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

    $("body").on("click",".block-delete-button i",function () {
        let service = $(this).closest(".service-item");
        let transport_item = $(this).closest(".transport-item");
        let special_service_item = $(this).closest(".special-service-item");
        if (service.length){
            let hr = service.prev("hr");
            hr.remove();
            service.remove();
        }
        else if(transport_item.length){
            let service = $(this).closest(".transport-item");
            let hr = service.prev("hr");
            hr.remove();
            service.remove();
        }
        else if(special_service_item.length){
            let service = $(this).closest(".special-service-item");
            let hr = service.prev("hr");
            hr.remove();
            service.remove();
        }
        $("#document_form input").eq(3).keyup();


    });
});

window.addEventListener("beforeprint", function(event) {
    if ($('body').find('.print-area').length){
        $("body").addClass('print-layout');
    }
});

// offline and compress variable comes from index page php execution


function setConnected(isConnected){
    let offline_links = ["pos","invoice","items","#list","branch-items","#","customers","companies"];
    if( isConnected ){
        Models.connection = 1;
        $("[href]").each(function () {
            $(this).removeClass("disabled");
        });
        $(".not-allow-offline").removeClass("disabled");
        if(Models.offline_switch){
            $(".notification-signal").removeClass("uk-hidden");
            $(".offline-symbol").remove();
        }



    } else {
        Models.connection = 0;
        $("[href]").not(".allow-offline").each(function () {
            let link = $(this).attr("href");
            let index = offline_links.indexOf(link);
            if (index === -1){
                $(this).addClass("disabled");
            }
        });
        $(".not-allow-offline").addClass("disabled");

        if (Models.offline_switch){
            $(".notification-signal").addClass("uk-hidden");
            let offline_template = $(".offline-pin-symbol").html();
            if (offline_template !== undefined && !$(".offline-symbol").length){
                $(".uk-navbar-nav.user_actions").prepend(offline_template);
            }
        }

    }
}
$(window).bind('online', function(){
    // set the connection status to true
    setConnected(true);
});
$(window).bind('offline', function(){
    // set the connection status to false
    setConnected(false);
});
if(navigator.onLine){
    // set the connection status to true
    setConnected(true);
} else {
    // Not online, set the connection status to false
    setConnected(false);
}

Models.connection = 1;

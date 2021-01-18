var page_team = function ($scope) {
    var $grid = $('#teamGrid');
    var $customModal = $('#team-custom-ligthbox');
    if($customModal.length) {
        var lightbox = UIkit.modal('#team-custom-ligthbox', {
            center: true
        });

        $("#page_content").on('click','.team-custom-modal-open', function(e) {
            e.preventDefault();
            $(this).addClass('jQ-lightbox-triggered');

            var imageId = $(this).attr('data-image-id');
            var lightbox_data = Models.filter_in_array($scope.teams,{id:imageId});
            var $invoice_template = $('#team-lightbox-template-content'),
                template = $invoice_template.html(),
                template_compiled = Handlebars.compile(template),
                context = lightbox_data,
                theCompiledHtml = template_compiled(context);

            $('#team-lightbox-content').html(theCompiledHtml);

            lightbox.show();
        });

        $customModal.on('click','.uk-slidenav-previous',function(e) {
            e.preventDefault();
            var $prev = $grid.find('.jQ-lightbox-triggered').closest('.md-card').parent('div').prev('div').find('.custom-modal-open');
            if($prev.length) {
                lightbox.hide();
                setTimeout(function() {
                    $prev.trigger('click')
                }, 300)
            }
        });
        $customModal.on('click','.uk-slidenav-next',function(e) {
            e.preventDefault();
            var $next = $grid.find('.jQ-lightbox-triggered').closest('.md-card').parent('div').next('div').find('.custom-modal-open');
            if($next.length) {
                lightbox.hide();
                setTimeout(function() {
                    $next.trigger('click')
                }, 300)
            }
        });

        $customModal.on({
            'hide.uk.modal': function(){
                $grid.find('.jQ-lightbox-triggered').removeClass('jQ-lightbox-triggered')
            }
        });

    }
};
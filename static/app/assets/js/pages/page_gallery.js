var page_gallery = function ($scope=null) {
    var $grid = $('#galleryGrid');
    var $customModal = $('#custom-ligthbox');
    if($customModal.length) {
        var lightbox = UIkit.modal('#custom-ligthbox', {
            center: true
        });
        var dependency = "#page_content";
        if (!$scope){
            dependency = document;
        }
        $(dependency).on('click','.custom-modal-open', function(e) {
            e.preventDefault();
            $(this).addClass('jQ-lightbox-triggered');
            var lightbox_data;
            var imageId = $(this).attr('data-image-id');
            if ($scope){
                lightbox_data = Models.filter_in_array($scope.features,{id:imageId});
            }
            else{
                var slide = $(this).closest("li");
                var image = slide.find("img").attr("src");
                var heading = slide.find(".heading").text();
                var description = slide.find(".description").text();
                lightbox_data = {
                    image:image,
                    id:imageId,
                    heading:heading,
                    description:description
                };
            }


            var $invoice_template = $('#lightbox-template-content'),
                template = $invoice_template.html(),
                template_compiled = Handlebars.compile(template),
                context = lightbox_data,
                theCompiledHtml = template_compiled(context);

            $('#lightbox-content').html(theCompiledHtml);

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
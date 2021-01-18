CKEDITOR.plugins.add("templateParams",{
    icons:'referralLink',
    requires: ['richcombo'],
    init:function (editor) {
        var config = editor.config;
        editor.ui.addRichCombo( 'my-combo', {
            label: 'Template params',
            title: 'Template params',
            // toolbar: 'basicstyles,0',

            panel: {
                css: [ CKEDITOR.skin.getPath( 'editor' ) ].concat( config.contentsCss ),
                multiSelect: false,
                attributes: { 'aria-label': 'Template params' }
            },

            init: function() {
                var data = CKEDITOR.template_params;
                for (var item of data){
                    this.add(item.value,item.label);
                }

            },

            onClick: function( value ) {
                editor.focus();
                editor.fire( 'saveSnapshot' );

                editor.insertHtml( value );

                editor.fire( 'saveSnapshot' );
            }
        } );


        // editor.addCommand("insertTemplateParams",{
        //     exec:function (editor) {
        //         editor.insertHtml(html_input);
        //     }
        // });
    }
});
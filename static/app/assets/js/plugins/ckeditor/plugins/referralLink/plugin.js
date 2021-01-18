let link = null;
if (CKEDITOR.referral_link !== undefined){
    link = CKEDITOR.referral_link;
}
let html_input = "<a href='"+link+"'> Referral link </a>";
if (!CKEDITOR.anchor){
    html_input = link;
}
CKEDITOR.plugins.add("referralLink",{
    icons:"referralLink",
    init:function (editor) {
        editor.ui.addButton("referralLink",{
            label:"Insert referral link",
            command:"insertRererralLink",
            toolbar:"insert"
        });
        editor.addCommand("insertRererralLink",{
            exec:function (editor) {
                editor.insertHtml(html_input);
            }
        });
    }
});
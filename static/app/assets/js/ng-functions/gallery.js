Models.gallery_2 = function ($scope) {
    let gallery_2 = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/pages/page_gallery.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {

            };
            this.script_load(function () {
                Object.assign(default_options,options);
                page_gallery($scope);
            });
            return default_options;

        }

    };
    return gallery_2;
};

Models.gallery_team_2 = function ($scope) {
    let gallery_2 = {
        script_load:function (call_back) {
            Models.script_load("static/app/assets/js/pages/page_team.js",function () {
                call_back();
            });
        },
        init:function (options) {
            let default_options = {

            };
            this.script_load(function () {
                Object.assign(default_options,options);
                page_team($scope);
            });
            return default_options;

        }

    };
    return gallery_2;
};

/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The product page's breadcrumbs take their category crumbs from this module's menu. The mixin is applied after
 * the catalogue's mixin of the same widget (the module's sequence names the catalogue), and is fetched only where
 * the platform's breadcrumbs widget is loaded.
 */
var config = {
    config: {
        mixins: {
            'Magento_Theme/js/view/breadcrumbs': {
                'Hryvinskyi_MegaMenuFrontend/js/breadcrumbs-mixin': true
            }
        }
    }
};

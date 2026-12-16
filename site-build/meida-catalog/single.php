<?php if(!defined('ABSPATH'))exit;$GLOBALS['mc_catalog_context']=get_queried_object_id(); ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>>
<?php wp_body_open();echo mc_render_layout('header'); ?>
<main id="mc-page"><?php echo mc_render_layout(get_post_type()==='meida_product'?'product':'case'); ?></main>
<?php echo mc_render_layout('footer');wp_footer(); ?>
</body></html>

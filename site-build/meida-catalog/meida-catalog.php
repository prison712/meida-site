<?php
/**
 * Plugin Name: Meida Catalog & Project Templates
 * Description: Structured educational furniture catalog and project records with shared Elementor layouts.
 * Version: 2.0.2
 * Author: Meida Group
 */
if (!defined('ABSPATH')) { exit; }
define('MC_CATALOG_DIR', plugin_dir_path(__FILE__));
define('MC_CATALOG_URL', plugin_dir_url(__FILE__));

function mc_fields($type) {
    $common = array('source_id'=>'来源ID','summary'=>'简短介绍','category_key'=>'分类标识','category_intro'=>'分类介绍','source'=>'资料来源','applications'=>'应用场景','features'=>'特点（每行一条）','gallery'=>'项目图库');
    $product = array('model'=>'产品型号','dimensions'=>'尺寸','materials'=>'材料','construction'=>'结构','customization'=>'定制选项','missing'=>'报价前需确认');
    $case = array('location'=>'项目地点','scope'=>'家具配置范围','type_label'=>'空间类型说明');
    return array_merge($common, $type === 'meida_product' ? $product : $case);
}
function mc_register_content() {
    foreach (array('meida_product'=>array('产品','products','meida-products'),'meida_case'=>array('项目案例','projects','meida-cases')) as $type=>$item) {
        register_post_type($type,array('labels'=>array('name'=>$item[0],'singular_name'=>$item[0],'add_new_item'=>'新增'.$item[0],'edit_item'=>'编辑'.$item[0]),'public'=>true,'show_in_rest'=>true,'rest_base'=>$item[2],'has_archive'=>false,'rewrite'=>array('slug'=>$item[1],'with_front'=>false),'supports'=>array('title','editor','excerpt','thumbnail','custom-fields','revisions','page-attributes'),'menu_icon'=>$type==='meida_product'?'dashicons-products':'dashicons-building','menu_position'=>$type==='meida_product'?21:22));
        foreach (mc_fields($type) as $key=>$label) {
            $args=array('single'=>true,'type'=>'string','show_in_rest'=>true,'sanitize_callback'=>'sanitize_textarea_field','auth_callback'=>function(){return current_user_can('edit_posts');});
            if ($key==='features') {$args['type']='array';$args['default']=array();$args['show_in_rest']=array('schema'=>array('type'=>'array','items'=>array('type'=>'string')));$args['sanitize_callback']='mc_sanitize_features';}
            if ($key==='gallery') {$args['type']='array';$args['default']=array();$args['show_in_rest']=array('schema'=>array('type'=>'array','items'=>array('type'=>'object','properties'=>array('id'=>array('type'=>'integer'),'label'=>array('type'=>'string'),'alt'=>array('type'=>'string')),'required'=>array('id'),'additionalProperties'=>false)));$args['sanitize_callback']='mc_sanitize_gallery';}
            register_post_meta($type,'mc_'.$key,$args);
        }
    }
    register_taxonomy('mc_product_category','meida_product',array('label'=>'产品分类','public'=>true,'hierarchical'=>true,'show_in_rest'=>true,'rest_base'=>'meida-product-categories','rewrite'=>array('slug'=>'product-category','with_front'=>false)));
    register_taxonomy('mc_project_space','meida_case',array('label'=>'项目空间','public'=>true,'hierarchical'=>true,'show_in_rest'=>true,'rest_base'=>'meida-project-spaces','rewrite'=>array('slug'=>'project-space','with_front'=>false)));
}
add_action('init','mc_register_content',9);
// Product/case admin uses classic meta boxes (structured fields + gallery), not the block editor.
add_filter('use_block_editor_for_post_type', function ($use, $type) {
    if (in_array($type, array('meida_product', 'meida_case'), true)) {
        return false;
    }
    return $use;
}, 10, 2);
function mc_sanitize_features($value){return is_array($value)?array_values(array_filter(array_map('sanitize_text_field',$value))):array();}
function mc_sanitize_gallery($value){$out=array();if(!is_array($value))return $out;foreach($value as $v){if(!is_array($v)||empty($v['id'])||get_post_type(absint($v['id']))!=='attachment')continue;$out[]=array('id'=>absint($v['id']),'label'=>sanitize_text_field($v['label']??''),'alt'=>sanitize_text_field($v['alt']??''));}return $out;}
register_activation_hook(__FILE__,function(){mc_register_content();flush_rewrite_rules();});
register_deactivation_hook(__FILE__,function(){flush_rewrite_rules();});

add_action('add_meta_boxes',function(){foreach(array('meida_product','meida_case') as $type)add_meta_box('mc-structured-fields','美达 — 结构化资料','mc_meta_box',$type,'normal','high');});
function mc_meta_box($post){
    wp_nonce_field('mc_save_fields','mc_fields_nonce');echo '<p>标题填写产品/项目名称，上方正文填写详细介绍。以下字段由统一模板自动读取。</p><table style="width:100%">';
    foreach(mc_fields($post->post_type) as $key=>$label){$value=get_post_meta($post->ID,'mc_'.$key,true);if($key==='gallery')continue;if($key==='features')$value=implode("\n",is_array($value)?$value:array());
        echo '<tr><th style="width:150px;text-align:left;vertical-align:top;padding:12px 8px"><label for="mc-'.esc_attr($key).'">'.esc_html($label).'</label></th><td style="padding:8px"><textarea id="mc-'.esc_attr($key).'" name="mc_fields['.esc_attr($key).']" rows="'.(in_array($key,array('model','source_id','category_key','location','type_label'),true)?1:3).'" style="width:100%">'.esc_textarea(is_string($value)?$value:'').'</textarea></td></tr>';
    }
    echo '</table>';$gallery=get_post_meta($post->ID,'mc_gallery',true);if(!is_array($gallery))$gallery=array();echo '<h3>图片图库</h3><p>第一张作为详情主图。可添加、移除、排序并修改图片说明。</p><input type="hidden" id="mc-gallery-data" name="mc_gallery_json" value="'.esc_attr(wp_json_encode($gallery)).'"><div id="mc-gallery-editor"></div><button type="button" class="button" id="mc-add-images">从媒体库添加图片</button>';
}
add_action('save_post',function($id){if(!isset($_POST['mc_fields_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mc_fields_nonce'])),'mc_save_fields')||defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE||!current_user_can('edit_post',$id))return;$type=get_post_type($id);if(!in_array($type,array('meida_product','meida_case'),true))return;$posted=isset($_POST['mc_fields'])&&is_array($_POST['mc_fields'])?wp_unslash($_POST['mc_fields']):array();foreach(mc_fields($type) as $key=>$label){if($key==='gallery')continue;$v=$posted[$key]??'';if($key==='features')$v=mc_sanitize_features(preg_split('/\r\n|\r|\n/',is_string($v)?$v:''));else $v=sanitize_textarea_field(is_string($v)?$v:'');update_post_meta($id,'mc_'.$key,$v);}if(isset($_POST['mc_gallery_json']))update_post_meta($id,'mc_gallery',mc_sanitize_gallery(json_decode(wp_unslash($_POST['mc_gallery_json']),true)));});
add_action('admin_enqueue_scripts',function($hook){$s=get_current_screen();if(!$s||!in_array($s->post_type,array('meida_product','meida_case'),true)||!in_array($hook,array('post.php','post-new.php'),true))return;wp_enqueue_media();wp_enqueue_script('mc-admin',MC_CATALOG_URL.'admin.js',array('jquery','media-editor'),'1.1.0',true);});

function mc_context_id(){
    if(!empty($GLOBALS['mc_catalog_context']))return absint($GLOBALS['mc_catalog_context']);
    $id=get_queried_object_id();if(in_array(get_post_type($id),array('meida_product','meida_case'),true))return $id;
    $current=get_the_ID();if(in_array(get_post_type($current),array('meida_product','meida_case'),true))return $current;
    $layouts=get_option('mc_catalog_layouts',array());$kind=($current===($layouts['case']??0))?'meida_case':'meida_product';
    $ids=get_posts(array('post_type'=>$kind,'post_status'=>array('publish','draft'),'numberposts'=>1,'fields'=>'ids','orderby'=>'ID','order'=>'ASC'));return $ids?absint($ids[0]):0;
}
function mc_value($field){$id=mc_context_id();if(!$id)return '';if($field==='title')return get_the_title($id);if($field==='description')return get_post_field('post_content',$id);if($field==='permalink')return get_permalink($id);if($field==='category'){$terms=wp_get_post_terms($id,get_post_type($id)==='meida_product'?'mc_product_category':'mc_project_space',array('fields'=>'names'));return is_wp_error($terms)?'':implode(' / ',$terms);}return get_post_meta($id,'mc_'.$field,true);}
function mc_render_layout($key){$map=get_option('mc_catalog_layouts',array());$id=absint($map[$key]??0);if(!$id||!class_exists('Elementor\\Plugin'))return '';return \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($id,true);}
add_shortcode('meida_layout',function($atts){$a=shortcode_atts(array('key'=>''),$atts);return in_array($a['key'],array('header','footer'),true)?mc_render_layout($a['key']):'';});
add_filter('template_include',function($template){if(is_singular(array('meida_product','meida_case'))&&class_exists('Elementor\\Plugin')&&get_option('mc_catalog_layouts'))return MC_CATALOG_DIR.'single.php';return $template;},99);
add_action('elementor/widgets/register',function($manager){require_once MC_CATALOG_DIR.'widgets.php';$manager->register(new MC_Field_Widget());$manager->register(new MC_Gallery_Widget());$manager->register(new MC_Listing_Widget());});
add_action('wp_enqueue_scripts',function(){if(is_singular(array('meida_product','meida_case'))||is_page(array(99,124,131))||is_singular('elementor_library')){wp_enqueue_style('mc-catalog',MC_CATALOG_URL.'catalog.css',array(),'2.0.2');wp_enqueue_script('mc-catalog-pagination',MC_CATALOG_URL.'catalog-pagination.js',array(),'2.0.2',true);wp_enqueue_script('mc-catalog',MC_CATALOG_URL.'catalog.js',array('mc-catalog-pagination'),'2.0.2',true);if(class_exists('Elementor\\Plugin')){\Elementor\Plugin::instance()->frontend->enqueue_styles();\Elementor\Plugin::instance()->frontend->enqueue_scripts();}}});
add_action('wp_footer',function(){if(!is_singular(array('meida_product','meida_case')))return;$ref=get_the_title();$model=get_post_meta(get_the_ID(),'mc_model',true);if($model)$ref.=' ('.$model.')';echo '<script type="application/json" id="mc-reference">'.wp_json_encode($ref,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';},5);
add_action('template_redirect',function(){if(empty($_GET['page_id']))return;$map=get_option('mc_catalog_legacy',array());$old=absint($_GET['page_id']);$new=absint($map[$old]??0);if($new&&get_post_status($new)==='publish'){wp_safe_redirect(get_permalink($new),301);exit;}},1);

add_action('rest_api_init',function(){
    register_rest_route('meida/v1','/layouts',array('methods'=>array('GET','POST'),'permission_callback'=>function(){return current_user_can('edit_theme_options');},'callback'=>function($r){
        $map=get_option('mc_catalog_layouts',array());if($r->get_method()==='POST'){
            $key=$r->get_param('key');if(!in_array($key,array('header','footer','product','case'),true))return new WP_Error('mc_key','Invalid layout key',array('status'=>400));$elements=$r->get_param('elements');if(!is_array($elements))return new WP_Error('mc_elements','Elements must be an array',array('status'=>400));
            $id=absint($map[$key]??0);if(!$id){$id=wp_insert_post(array('post_type'=>'elementor_library','post_status'=>'publish','post_title'=>'Meida — '.ucfirst($key).' Template'),true);if(is_wp_error($id))return $id;$map[$key]=$id;update_option('mc_catalog_layouts',$map,false);}
            update_post_meta($id,'_elementor_edit_mode','builder');update_post_meta($id,'_elementor_template_type','section');update_post_meta($id,'_elementor_version',defined('ELEMENTOR_VERSION')?ELEMENTOR_VERSION:'');update_post_meta($id,'_elementor_data',wp_slash(wp_json_encode($elements)));update_post_meta($id,'_elementor_page_settings',array('hide_title'=>'yes'));
            if(class_exists('Elementor\\Core\\Files\\CSS\\Post')){(new \Elementor\Core\Files\CSS\Post($id))->delete();}
        }
        $result=array('layouts'=>$map,'edit'=>array_map(function($id){return admin_url('post.php?post='.absint($id).'&action=elementor');},$map));
        $read_key=$r->get_param('key');if($r->get_method()==='GET'&&isset($map[$read_key]))$result['elements']=json_decode(get_post_meta($map[$read_key],'_elementor_data',true),true);
        return $result;
    }));
    register_rest_route('meida/v1','/legacy',array('methods'=>'POST','permission_callback'=>function(){return current_user_can('edit_theme_options');},'callback'=>function($r){$out=array();foreach((array)$r->get_param('map') as $old=>$new){$new=absint($new);if(in_array(get_post_type($new),array('meida_product','meida_case'),true))$out[absint($old)]=$new;}update_option('mc_catalog_legacy',$out,false);return array('redirects'=>count($out));}));
    register_rest_route('meida/v1','/status',array('methods'=>'GET','permission_callback'=>function(){return current_user_can('edit_posts');},'callback'=>function(){return array('products'=>wp_count_posts('meida_product'),'cases'=>wp_count_posts('meida_case'),'layouts'=>get_option('mc_catalog_layouts',array()));}));
});
add_action('admin_menu',function(){foreach(array('meida_product','meida_case') as $type)add_submenu_page('edit.php?post_type='.$type,'统一模板','统一模板','edit_theme_options','mc-templates-'.$type,'mc_templates_admin');});
function mc_templates_admin(){echo '<div class="wrap"><h1>Meida 统一 Elementor 模板</h1><p>修改模板即可更新所有产品/案例。产品资料请在产品或项目案例栏目编辑。</p>';foreach(get_option('mc_catalog_layouts',array()) as $key=>$id)echo '<p><a class="button button-primary" href="'.esc_url(admin_url('post.php?post='.absint($id).'&action=elementor')).'">编辑 '.esc_html(array('header'=>'公共头部','footer'=>'公共页脚','product'=>'产品详情模板','case'=>'案例详情模板')[$key]??$key).'</a></p>';echo '</div>';}

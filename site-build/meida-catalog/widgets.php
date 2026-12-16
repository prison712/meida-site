<?php
if(!defined('ABSPATH'))exit;
class MC_Field_Widget extends \Elementor\Widget_Base {
    protected function is_dynamic_content(): bool {return true;}
    public function get_name(){return 'mc_field';}
    public function get_title(){return 'Meida 动态字段';}
    public function get_icon(){return 'eicon-database';}
    public function get_categories(){return array('general');}
    protected function register_controls(){
        $this->start_controls_section('content',array('label'=>'字段内容'));
        $choices=array('title'=>'产品/案例名称','description'=>'详细介绍','category'=>'分类名称');foreach(mc_fields('meida_product')+mc_fields('meida_case') as $k=>$label)$choices[$k]=$label;
        $this->add_control('field',array('label'=>'读取字段','type'=>\Elementor\Controls_Manager::SELECT,'options'=>$choices,'default'=>'title'));
        $this->add_control('tag',array('label'=>'标签','type'=>\Elementor\Controls_Manager::SELECT,'options'=>array('h1'=>'H1','h2'=>'H2','h3'=>'H3','p'=>'段落','div'=>'内容区'),'default'=>'p'));
        $this->end_controls_section();$this->start_controls_section('style',array('label'=>'文字样式','tab'=>\Elementor\Controls_Manager::TAB_STYLE));
        $this->add_control('text_color',array('label'=>'颜色','type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#10243A','selectors'=>array('{{WRAPPER}} [data-mc-value]'=>'color:{{VALUE}};')));
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),array('name'=>'typography','selector'=>'{{WRAPPER}} [data-mc-value]'));
        $this->end_controls_section();
    }
    protected function render(){
        $s=$this->get_settings_for_display();$field=$s['field']??'title';$tag=in_array($s['tag']??'',array('h1','h2','h3','p','div'),true)?$s['tag']:'p';$value=mc_value($field);
        if($field==='description'){echo '<div data-mc-value>'.wpautop(wp_kses_post(is_string($value)?$value:'')).'</div>';return;}
        if(is_array($value)){echo '<ul data-mc-value>';foreach($value as $v)if(is_string($v))echo '<li>'.esc_html($v).'</li>';echo '</ul>';return;}
        echo '<'.$tag.' data-mc-value>'.nl2br(esc_html(is_string($value)?$value:'')).'</'.$tag.'>';
    }
}
class MC_Gallery_Widget extends \Elementor\Widget_Base {
    protected function is_dynamic_content(): bool {return true;}
    public function get_name(){return 'mc_gallery';}
    public function get_title(){return 'Meida 产品/案例图库';}
    public function get_icon(){return 'eicon-gallery-grid';}
    public function get_categories(){return array('general');}
    protected function register_controls(){
        $this->start_controls_section('content',array('label'=>'图库'));
        $this->add_control('show_thumbs',array('label'=>'显示缩略图','type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes'));
        $this->add_responsive_control('image_height',array('label'=>'主图高度','type'=>\Elementor\Controls_Manager::SLIDER,'range'=>array('px'=>array('min'=>200,'max'=>800)),'default'=>array('size'=>470,'unit'=>'px'),'selectors'=>array('{{WRAPPER}} [data-mc-gallery-main] img'=>'height:{{SIZE}}{{UNIT}};')));
        $this->end_controls_section();
    }
    protected function render(){
        $id=mc_context_id();$images=get_post_meta($id,'mc_gallery',true);if(!$images){$featured=get_post_thumbnail_id($id);$images=$featured?array(array('id'=>$featured,'alt'=>get_the_title($id),'label'=>'Product image')):array();}if(!$images)return;
        $first=$images[0];echo '<div data-mc-gallery><a data-mc-gallery-main href="'.esc_url(wp_get_attachment_url($first['id'])).'" target="_blank" rel="noopener">'.wp_get_attachment_image($first['id'],'large',false,array('alt'=>$first['alt']?:get_the_title($id),'loading'=>'eager')).'</a>';
        if($this->get_settings_for_display('show_thumbs')==='yes'&&count($images)>1){echo '<div data-mc-thumbnails>';foreach($images as $i=>$image){$u=wp_get_attachment_url($image['id']);echo '<button type="button" data-mc-thumb data-src="'.esc_url($u).'" data-alt="'.esc_attr($image['alt']).'" aria-label="'.esc_attr('Show '.($image['label']?:'image '.($i+1))).'" aria-pressed="'.($i===0?'true':'false').'">'.wp_get_attachment_image($image['id'],'thumbnail',false,array('alt'=>'')).'<span>'.esc_html($image['label']).'</span></button>';}echo '</div>';}
        echo '</div>';
    }
}
class MC_Listing_Widget extends \Elementor\Widget_Base {
    protected function is_dynamic_content(): bool {return true;}
    public function get_name(){return 'mc_listing';}
    public function get_title(){return 'Meida 产品/案例目录';}
    public function get_icon(){return 'eicon-posts-grid';}
    public function get_categories(){return array('general');}
    protected function register_controls(){
        $this->start_controls_section('content',array('label'=>'目录内容'));
        $this->add_control('kind',array('label'=>'内容类型','type'=>\Elementor\Controls_Manager::SELECT,'options'=>array('products'=>'产品','cases'=>'项目案例'),'default'=>'products'));
        $this->add_control('per_page',array('label'=>'每次展示数量','type'=>\Elementor\Controls_Manager::NUMBER,'default'=>12,'min'=>1,'max'=>50));
        $this->add_control('case_layout',array('label'=>'案例展示布局','type'=>\Elementor\Controls_Manager::SELECT,'options'=>array('editorial'=>'原项目：错落案例墙','grid'=>'标准网格'),'default'=>'editorial','condition'=>array('kind'=>'cases')));
        $this->end_controls_section();$this->start_controls_section('style',array('label'=>'目录样式','tab'=>\Elementor\Controls_Manager::TAB_STYLE));
        $this->add_control('accent',array('label'=>'强调色','type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#FF6B2C','selectors'=>array('{{WRAPPER}} [data-mc-catalog]'=>'--mc-accent:{{VALUE}};')));
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),array('name'=>'title_typography','selector'=>'{{WRAPPER}} [data-mc-card-title]'));
        $this->end_controls_section();
    }
    private function product_families(){
        return array(
            'desk-chair'=>array('Desk & Chair','Classroom learning systems'),
            'high-school-bed'=>array('High School Dormitory','Space-efficient bunk systems'),
            'university-bed'=>array('University Dormitory','Integrated apartment beds'),
            'steel-bunk-bed'=>array('Steel Bunk Beds','Durable shared-room essentials'),
            'tables'=>array('Tables','Study and computer tables'),
            'coat-racks'=>array('Coat Racks','Compact storage accessories'),
        );
    }
    private function product_scene_id($gallery){
        if(!is_array($gallery))return 0;
        foreach($gallery as $image){
            $text=($image['label']??'').' '.($image['alt']??'');
            if(preg_match('/scene|room|classroom|dormitory|场景/i',$text))return absint($image['id']??0);
        }
        return !empty($gallery[1]['id'])?absint($gallery[1]['id']):0;
    }
    private function render_product_catalog($posts,$terms,$step){
        $families=$this->product_families();$term_map=array();foreach($terms as $term)$term_map[$term->slug]=$term;
        $scene_id=0;foreach($posts as $post){$scene_id=$this->product_scene_id(get_post_meta($post->ID,'mc_gallery',true));if($scene_id)break;}
        echo '<div id="mc-catalog-products" data-mc-catalog data-kind="products" data-layout="showroom" data-step="'.max(1,absint($step)).'">';
        echo '<section data-mc-showroom><div data-mc-showroom-media>';
        if($scene_id)echo wp_get_attachment_image($scene_id,'large',false,array('alt'=>'Meida campus furniture in a completed learning space','loading'=>'eager'));
        echo '<span>Campus Spaces / 2026</span></div><div data-mc-showroom-copy><p data-mc-eyebrow>Campus Application Gallery</p><h2>Six product systems.<br>One complete campus.</h2><p>Explore classroom, dormitory and supporting furniture through a focused collection for education projects.</p><div data-mc-family-links>';
        $number=0;foreach($families as $slug=>$family){$number++;$count=isset($term_map[$slug])?absint($term_map[$slug]->count):0;echo '<button type="button" data-category="'.esc_attr($slug).'" aria-pressed="false"><span>'.esc_html(str_pad((string)$number,2,'0',STR_PAD_LEFT)).'</span><strong>'.esc_html($family[0]).'</strong><small>'.esc_html($count).' products</small></button>';}
        echo '</div></div></section>';
        echo '<section data-mc-library-intro><div><p data-mc-eyebrow>Product Catalog / 42 Models</p><h2>Furniture systems for learning and living.</h2></div><p>Filter by product family, search by model, and open any item for its full image set and specification details.</p></section>';
        echo '<div data-mc-library-layout><aside data-mc-family-rail><p>Browse by family</p><button type="button" data-category="all" aria-pressed="true"><span>All Products</span><small>'.count($posts).'</small></button>';
        $number=0;foreach($families as $slug=>$family){$number++;$count=isset($term_map[$slug])?absint($term_map[$slug]->count):0;echo '<button type="button" data-category="'.esc_attr($slug).'" aria-pressed="false"><span><i>'.esc_html(str_pad((string)$number,2,'0',STR_PAD_LEFT)).'</i>'.esc_html($family[0]).'</span><small>'.esc_html($count).'</small></button>';}
        echo '</aside><main data-mc-library-main><div data-mc-toolbar><label><span>Search products</span><input type="search" data-mc-search placeholder="Model, product or application"></label><label><span>Sort by</span><select data-mc-sort><option value="catalog">Catalog order</option><option value="name">Name A–Z</option><option value="category">Category</option></select></label></div><div data-mc-result-line><p role="status" aria-live="polite" data-mc-count>'.count($posts).' products</p><button type="button" data-mc-clear>Clear filters</button></div><div data-mc-grid>';
        foreach($posts as $index=>$post){
            $id=$post->ID;$item_terms=wp_get_post_terms($id,'mc_product_category');$keys=is_wp_error($item_terms)?array():array_map(function($t){return $t->slug;},$item_terms);$category=is_wp_error($item_terms)?'':implode(' / ',array_map(function($t){return $t->name;},$item_terms));$model=get_post_meta($id,'mc_model',true);$summary=get_post_meta($id,'mc_summary',true);$spec=get_post_meta($id,'mc_dimensions',true);$link=get_permalink($id);$featured=get_post_thumbnail_id($id);$gallery=get_post_meta($id,'mc_gallery',true);$scene=$this->product_scene_id($gallery);$search=implode(' ',array($post->post_title,$model,$summary,$spec,$category));
            echo '<article data-mc-card data-categories="'.esc_attr(wp_json_encode($keys)).'" data-name="'.esc_attr($post->post_title).'" data-search="'.esc_attr($search).'" data-url="'.esc_url($link).'"><a data-mc-card-image href="'.esc_url($link).'" aria-label="'.esc_attr($post->post_title).'">';
            if($featured)echo wp_get_attachment_image($featured,'large',false,array('alt'=>$post->post_title,'class'=>'mc-product-photo','loading'=>$index<3?'eager':'lazy'));
            if($scene&&$scene!==$featured)echo wp_get_attachment_image($scene,'large',false,array('alt'=>'','class'=>'mc-scene-photo','loading'=>'lazy'));
            echo '<span data-mc-card-index>'.esc_html(str_pad((string)($index+1),2,'0',STR_PAD_LEFT)).'</span>';
            if($spec)echo '<span data-mc-card-spec>'.esc_html(wp_trim_words($spec,18,'…')).'</span>';
            echo '</a><div data-mc-card-body><div><p data-mc-category>'.esc_html($category).'</p><p data-mc-model>'.esc_html($model).'</p></div><h3 data-mc-card-title><a href="'.esc_url($link).'">'.esc_html($post->post_title).'</a></h3><a data-mc-detail-link href="'.esc_url($link).'">View product <span aria-hidden="true">↗</span></a></div></article>';
        }
        echo '</div><div data-mc-empty hidden><h3>No matching products</h3><p>Try another keyword or clear the filters.</p></div><nav data-mc-pagination aria-label="Catalog pages"></nav></main></div>';
        echo '<section data-mc-project-cta><div><p data-mc-eyebrow>Project Support</p><h2>Planning a campus furniture project?</h2></div><p>Share your room list, quantities and target market. Our team will prepare a coordinated furniture proposal.</p><a href="/contact-us/">Start a project <span aria-hidden="true">↗</span></a></section></div>';
    }
    protected function render(){
        $s=$this->get_settings_for_display();$is_case=($s['kind']??'products')==='cases';$type=$is_case?'meida_case':'meida_product';$taxonomy=$is_case?'mc_project_space':'mc_product_category';$kind=$is_case?'cases':'products';$posts=get_posts(array('post_type'=>$type,'post_status'=>'publish','numberposts'=>-1,'orderby'=>array('menu_order'=>'ASC','ID'=>'ASC')));$terms=get_terms(array('taxonomy'=>$taxonomy,'hide_empty'=>true));
        if(!$is_case){$this->render_product_catalog($posts,$terms,$s['per_page']??12);return;}
        $layout=$is_case&&($s['case_layout']??'editorial')==='editorial'?'editorial':'grid';
        echo '<div id="mc-catalog-'.$kind.'" data-mc-catalog data-kind="'.esc_attr($kind).'" data-layout="'.esc_attr($layout).'" data-step="'.max(1,absint($s['per_page']??12)).'">';
        echo '<div data-mc-toolbar><label>Search '.esc_html($kind).'<input type="search" data-mc-search placeholder="'.($is_case?'Search school or location':'Search model or product').'"></label><label>Sort by<select data-mc-sort><option value="catalog">Catalog order</option><option value="name">Name A–Z</option><option value="category">Category</option></select></label></div><div data-mc-filters><button type="button" data-category="all" aria-pressed="true">All '.esc_html(ucfirst($kind)).'</button>';
        foreach($terms as $term)echo '<button type="button" data-category="'.esc_attr($term->slug).'" aria-pressed="false">'.esc_html($term->name).' <small>('.absint($term->count).')</small></button>';
        echo '</div><div data-mc-result-line><p role="status" aria-live="polite" data-mc-count>'.count($posts).' '.esc_html($kind).'</p><button type="button" data-mc-clear>Clear Filters</button></div><div data-mc-grid>';
        foreach($posts as $index=>$post){
            $id=$post->ID;$item_terms=wp_get_post_terms($id,$taxonomy);$keys=array_map(function($t){return $t->slug;},$item_terms);$category=implode(' / ',array_map(function($t){return $t->name;},$item_terms));$model=get_post_meta($id,'mc_model',true);$summary=get_post_meta($id,'mc_summary',true);$location=get_post_meta($id,'mc_location',true);$link=get_permalink($id);$featured=get_post_thumbnail_id($id);$gallery=get_post_meta($id,'mc_gallery',true);$campus=0;$project=0;
            if($is_case&&is_array($gallery)){foreach($gallery as $image){if(preg_match('/campus|institution|entrance/i',($image['alt']??'').' '.($image['label']??'')))$campus=$campus?:$image['id'];else $project=$project?:$image['id'];}}
            $cover=$featured?:($campus?:$project);$alternate=$cover===$campus?$project:$campus;$search=implode(' ',array($post->post_title,$model,$summary,$location,$category));
            $shape=$index===0?'hero':(in_array($index,array(5,10,15),true)?'wide':(in_array($index,array(3,8,13),true)?'tall':'standard'));
            echo '<article data-mc-card data-shape="'.esc_attr($shape).'" data-categories="'.esc_attr(wp_json_encode($keys)).'" data-name="'.esc_attr($post->post_title).'" data-search="'.esc_attr($search).'" data-url="'.esc_url($link).'"><a data-mc-card-image href="'.esc_url($link).'" aria-label="'.esc_attr($post->post_title).'">';
            if($cover)echo wp_get_attachment_image($cover,'large',false,array('alt'=>$post->post_title,'class'=>$is_case?'mc-cover-photo':'mc-product-photo','loading'=>'lazy'));
            if($is_case&&$alternate&&$alternate!==$cover)echo wp_get_attachment_image($alternate,'large',false,array('alt'=>'','class'=>'mc-alternate-photo','loading'=>'lazy'));
            if($is_case)echo '<span data-mc-photo-shade aria-hidden="true"></span>';
            if($is_case)echo '</a><div data-mc-case-top><span data-mc-index>'.esc_html(str_pad((string)($index+1),2,'0',STR_PAD_LEFT)).'</span><span data-mc-place>'.esc_html($location).'</span></div><div data-mc-card-body><p data-mc-category>'.esc_html(get_post_meta($id,'mc_type_label',true)?:$category).'</p><h3 data-mc-card-title><a href="'.esc_url($link).'">'.esc_html($post->post_title).'</a></h3><p data-mc-summary>'.esc_html($summary).'</p><a data-mc-detail-link href="'.esc_url($link).'">Open Project <span aria-hidden="true">↗</span></a></div></article>';
            if($is_case)continue;
            echo '</a><div data-mc-card-body><p data-mc-category>'.esc_html($category).'</p><h3 data-mc-card-title><a href="'.esc_url($link).'">'.esc_html($post->post_title).'</a></h3><p data-mc-model>'.esc_html($is_case?$location:$model).'</p>';
            if($is_case)echo '<p>'.esc_html($summary).'</p>';
            echo '<a data-mc-detail-link href="'.esc_url($link).'">'.($is_case?'View Project':'View Details').' ↗</a></div></article>';
        }
        echo '</div><div data-mc-empty hidden><h3>No matching '.esc_html($kind).'</h3><p>Try a different keyword or clear the filters.</p></div><nav data-mc-pagination aria-label="Catalog pages"></nav></div>';
    }
}

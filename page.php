<?php defined('ABSPATH')||exit;
$call=is_page('project-discovery-call');
$base=plugin_dir_url(__FILE__);
if(!$call){nocache_headers();header('Referrer-Policy: no-referrer');add_action('wp_head',function(){echo '<script>if(location.hash.startsWith("#quote=")||location.search.includes("krpaid=")){window.krqEntry={hash:location.hash,search:location.search};history.replaceState(null,"",location.pathname)}</script>';},-9999);}
wp_enqueue_style('krq-v2',$base.'editorial.css',[],filemtime(__DIR__.'/editorial.css'));
get_header(); ?>
<main id="kr-quote" data-clarity-mask="true">

<div class="strip"><span><?=esc_html(get_bloginfo("name"))?></span><label>Display currency <select id="kr-unit" aria-label="Display currency"><option>USD</option><option>TTD</option><option>JMD</option></select></label></div>
<?=do_shortcode('[kr_concierge]')?>
<div id="kr-alert" role="alert"></div>
<div class="endnote"><span>Questions about your quote?</span> <a href="mailto:<?=esc_attr(dpsc_inbox())?>">Email our team ↗</a></div>
<script src="<?=esc_url($base)?>journey.js?v=<?=filemtime(__DIR__.'/journey.js')?>"></script>
</main><?php get_footer();
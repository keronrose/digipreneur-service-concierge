<?php
/*
Plugin Name: Digipreneur Service Concierge
Description: Guided service selection, interactive estimates, private quotations, revisions and reporting.
Version: 3.0.0
Author: Keron Rose
Author URI: https://keronrose.com/
License: GPL-2.0-or-later
Requires PHP: 8.1
Requires at least: 6.0
Update URI: https://github.com/keronrose/digipreneur-service-concierge
*/
defined('ABSPATH') || exit;

function dpsc_choices() {
    $rows = get_option('dpsc_catalog', "Understand my audience|Audience research|Who are you trying to reach?\nImprove my website|Website review|Which page needs attention?\nPlan a workshop|Training|What should participants learn?");
    $choices = [];
    foreach (explode("\n", $rows) as $row) {
        $fields = array_map('trim', explode('|', $row));
        if (count($fields) === 3 && !in_array('', $fields, true)) {
            $choices[md5($row)] = $fields;
        }
    }
    return $choices;
}

add_action('admin_init', function () {
    register_setting('dpsc', 'dpsc_catalog', ['sanitize_callback'=>'sanitize_textarea_field']);
});
add_action('admin_menu', function () {
    add_options_page('Service finder','Service finder','manage_options','dpsc',function () {
        $rows = array_map(function ($item) {return implode('|',$item);}, dpsc_choices());
        echo '<div class="wrap"><h1>Service finder</h1><form method="post" action="options.php">';
        settings_fields('dpsc');
        echo '<label for="catalog">One route per line. Goal | Service | Follow-up question</label><br><textarea class="large-text" id="catalog" name="dpsc_catalog" rows="10">'.esc_textarea(implode("\n",$rows)).'</textarea>';
        submit_button();
        echo '</form></div>';
    });
});
add_action('init', function () {
    $caps = array_fill_keys(explode(' ','read read_post edit_post delete_post edit_posts edit_others_posts delete_posts delete_private_posts delete_published_posts delete_others_posts edit_private_posts edit_published_posts publish_posts read_private_posts'),'manage_options');
    $caps['create_posts']='do_not_allow';
    register_post_type('dpsc_request',[
        'label'=>'Service requests','public'=>false,'show_ui'=>true,'show_in_rest'=>false,
        'can_export'=>false,'supports'=>['title','editor'],'capabilities'=>$caps,'map_meta_cap'=>false
    ]);
});
add_shortcode('digipreneur_concierge', function () {
    if (isset($_GET['dpsc_sent'])) return '<p role="status">Thank you. Your request has been recorded.</p>';
    $choices=dpsc_choices();
    if (!$choices) return '<p>Online requests are currently closed.</p>';
    ob_start(); ?>
    <form class="dpsc" action="<?=esc_url(admin_url('admin-post.php'))?>" method="post">
      <input type="hidden" name="action" value="dpsc_send">
      <?php wp_nonce_field('dpsc_send'); ?>
      <label hidden>Leave blank<input name="fax" tabindex="-1" autocomplete="off"></label>
      <h2>What can I help you with?</h2>
      <label>Choose a goal<select name="route" required><option value="">Select one</option>
      <?php foreach ($choices as $key=>[$goal,$service,$prompt]): ?>
        <option value="<?=esc_attr($key)?>" data-service="<?=esc_attr($service)?>" data-prompt="<?=esc_attr($prompt)?>"><?=esc_html($goal)?></option>
      <?php endforeach; ?></select></label>
      <fieldset><legend aria-live="polite">Your request</legend>
      <label><span>Tell me about your needs</span><textarea name="brief" maxlength="2000" required></textarea></label>
      <label>Name<input name="person" maxlength="100" autocomplete="name" required></label>
      <label>Email<input type="email" name="email" autocomplete="email" required></label>
      <label><input type="checkbox" required name="consent" value="yes"> I agree to storage and follow-up about this request.</label>
      <?php the_privacy_policy_link(); ?>
      <button>Request a quote ↗</button></fieldset>
    </form>
    <script>
    (form=>{
      const select=form.querySelector('select'),group=form.querySelector('fieldset');
      function update(){
        const route=select.selectedOptions[0];
        group.hidden=!select.value;
        group.disabled=group.hidden;
        if(select.value){
          group.querySelector('legend').textContent='Suggested service — '+route.dataset.service;
          group.querySelector('span').textContent=route.dataset.prompt;
        }
      }
      select.addEventListener('change',update);
      window.addEventListener('pageshow',update);
      update();
    })(document.currentScript.previousElementSibling);
    </script>
    <style>
    .dpsc{max-width:680px;margin:auto;padding:5%;background:#f6f5f0;color:#111}
    .dpsc fieldset{border:0;padding:0;margin:2em 0;min-width:0}.dpsc legend{font-weight:bold;font-size:1.3em}
    .dpsc label,.dpsc button{display:block;margin:1em 0}.dpsc [hidden]{display:none!important}
    .dpsc :is(select,textarea,input:not([type=checkbox])){display:block;width:100%;padding:.7em;box-sizing:border-box}
    .dpsc button{background:#111;color:white;padding:1em 2em}
    </style>
    <?php return ob_get_clean();
});
function dpsc_send() {
    check_admin_referer('dpsc_send');
    $read=static function ($key) {return isset($_POST[$key]) && is_string($_POST[$key]) ? trim(wp_unslash($_POST[$key])) : '';};
    $route=dpsc_choices()[$read('route')]??null;
    $email=sanitize_email($read('email'));
    $name=sanitize_text_field($read('person'));
    $brief=sanitize_textarea_field($read('brief'));
    $key='dpsc_'.wp_hash($_SERVER['REMOTE_ADDR']??'local');
    if (!$route || $read('fax') || $read('consent')!=='yes' || !is_email($email) || !$name || !$brief || strlen($brief)>8000 || strlen($name)>400) wp_die('Please review the form.', '', ['response'=>400]);
    if (get_transient($key)) wp_die('Please wait a minute before sending again.', '', ['response'=>429]);
    set_transient($key,1,60);
    $id=wp_insert_post(wp_slash(['post_type'=>'dpsc_request','post_status'=>'private','post_title'=>$route[1],
        'post_content'=>esc_html("$name\n$email\n$route[0]\n$route[2]\n$brief\nConsent recorded")]),true);
    if (is_wp_error($id) || !$id) wp_die('Unable to save the request.');
    wp_mail(get_option('admin_email'),'New service request',admin_url('post.php?post='.$id.'&action=edit'));
    wp_safe_redirect(add_query_arg('dpsc_sent','1',wp_get_referer()?:home_url('/')));
    exit;
}
add_action('admin_post_dpsc_send','dpsc_send');
add_action('admin_post_nopriv_dpsc_send','dpsc_send');

// Keep existing shortcode installations independent of the quotation page.
require_once __DIR__.'/quotation.php';
register_activation_hook(__FILE__, 'krq_schema');
add_action('admin_init', static function(){
    if (current_user_can('manage_options') && !get_option('dpsc_schema_v3') && krq_schema() !== false) update_option('dpsc_schema_v3',1,false);
});
function dpsc_inbox(){
    $mail=apply_filters('dpsc_contact_email',get_option('admin_email'));
    return is_email($mail)?$mail:get_option('admin_email');
}

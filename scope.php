<?php
defined('ABSPATH') || exit;

function krq_scope_rules() {
    return [
        'site' => [],
        'store' => ['checkout'],
        'eco' => ['checkout','follow','tool'],
    ];
}
function krq_scope_extras() {
    return ['checkout','booking','delivery','follow','seo','flow','tool','dash'];
}
function krq_inclusions() {
    $rules = krq_scope_rules();
    foreach (get_option('krq_inclusions', []) as $key => $ids) {
        if (isset($rules[$key])) $rules[$key] = array_values(array_intersect(krq_scope_extras(), (array)$ids));
    }
    return $rules;
}
function krq_scope_fields() {
    return [
        'Pages'=>['1–5','6–15','16 or more','Not sure'],
        'Products'=>['None','1–25','26–100','Over 100','Not sure'],
        'Migration'=>['No migration','Move existing content','Move orders or customer accounts','Not sure'],
        'Content'=>['Ready to use','I need help writing it','Not sure'],
        'Training'=>['Handover only','Team training','Not sure'],
        'Timeline'=>['Flexible','Within one month','Specific launch date']
    ];
}
function krq_scope_costs($answers, &$lines, &$once, &$notes) {
    $fees = get_option('krq_scope_fees', []);
    $review = [];
    foreach (krq_scope_fields() as $name => $choices) {
if (empty($answers[$name])) { $review[]=$name; continue; }
        $choice = $answers[$name] ?? 'Not sure';
        $i = array_search($choice, $choices, true);
        krq_need($i !== false, 'Please review the project details.');
        if ($i === 0) continue;
        $fee = $choice==='Not sure' ? 0 : (int)($fees[$name][$i] ?? 0);
        if ($fee > 0) {
            $lines[] = [$name, $choice, $fee, false];
            $once += $fee;
        } else {
            $review[] = $name.' ('.$choice.')';
        }
    }
    if ($review) $notes[] = 'Pending review and excluded from the subtotal — '.implode(', ', $review).'.';
    return $review;
}
function krq_scope_admin() {
    if (!current_user_can('manage_options')) return;
    if (isset($_POST['krq_scope_save'])) {
        check_admin_referer('krq_scope_save');
        $rules = $fees = [];
        foreach (krq_scope_rules() as $k=>$default) {
            $rules[$k]=array_values(array_intersect(krq_scope_extras(), (array)($_POST['inc'][$k]??[])));
        }
        foreach (krq_scope_fields() as $k=>$choices) foreach ($choices as $i=>$label) {
            if ($i && $label!=='Not sure') $fees[$k][$i]=max(0,min(999999,(int)($_POST['fees'][$k][$i]??0)));
        }
        update_option('krq_inclusions',$rules,false);
        update_option('krq_scope_fees',$fees,false);
        echo '<p role="status">Scope rules saved for future estimates.</p>';
    }
    $rules=krq_inclusions(); $fees=get_option('krq_scope_fees',[]); $cat=krq_catalog();
    echo '<details style="background:white;padding:20px;margin:16px 0"><summary><strong>Website packages and scope charges</strong></summary><form method="post">';
    wp_nonce_field('krq_scope_save');
    echo '<p>Checked features are included when selected. Other features use the service price. Keep package descriptions consistent with these rules.</p>';
    foreach ($rules as $k=>$ids) {
        echo '<h3>'.esc_html($cat[$k][2]).'</h3>';
        foreach (krq_scope_extras() as $id) printf('<label style="display:inline-block;margin:6px 14px 6px 0"><input type="checkbox" name="inc[%s][]" value="%s" %s> %s</label>', $k,$id,checked(in_array($id,$ids,true),true,false),esc_html($cat[$id][2]));
    }
    echo '<h3>Scope adjustments in USD</h3><p>Blank or zero means manual review. No extra fee is assumed. All builds require approval.</p>';
    foreach (krq_scope_fields() as $k=>$choices) foreach ($choices as $i=>$label) {
        if ($i && $label!=='Not sure') printf('<p><label><input type="number" min="0" max="999999" name="fees[%s][%d]" value="%s" placeholder="Review"> %s — %s</label></p>',$k,$i,esc_attr($fees[$k][$i]??''),$k,esc_html($label));
    }
    submit_button('Save scope rules','primary','krq_scope_save');
    echo '</form></details>';
}

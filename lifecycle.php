<?php
defined('ABSPATH') || exit;
function krq_event($id,$text){
    add_post_meta($id,'_krq_event',wp_slash(gmdate('Y-m-d H:i').' UTC · '.$text));
}
function krq_record_change($id,$q){
    $old=get_post_meta($id,'_krq_status',true);
    if(!empty($q['order'])){
        if(update_post_meta($id,'_krq_order',$q['order']))krq_queue_order($id,240);
    }
    if(!empty($q['capture']))update_post_meta($id,'_krq_capture',$q['capture']);
    if($old!==$q['status']){
        update_post_meta($id,'_krq_status',$q['status']);
        krq_event($id,$q['status']);
        if(!empty($q['v3'])&&!empty($q['crm'])&&!wp_next_scheduled('krq_sync',[$id]))wp_schedule_single_event(time()+30,'krq_sync',[$id]);
    }
}
function krq_active($q){
    return empty($q['order'])&&empty($q['capture'])&&!in_array($q['status'],['Paid','Declined','Accepted','Superseded','Refunded','Reversed','Partially refunded','Payment pending'],true);
}
function krq_present($id,$q,$x){
    $x['reminders']=!empty($q['remind'])&&!get_post_meta($id,'_krq_pause',true);
    $active=krq_active($q);
    $x['state']=$q['status'];$x['official']=!empty($q['official']);$x['revision']=$q['revision']??1;
    $x['editable']=$active&&!$x['official'];$x['canRespond']=$active;
    $x['client']=trim($q['name'].' · '.$q['company'],' ·');
    $x['selected']=$q['services']??[];
    if(!$active){$x['callUrl']='';$x['corp']=false;if(empty($q['order'])||!empty($q['capture'])||$q['status']==='Paid')$x['pay']=false;}
    return $x;
}
function krq_customer($op,$id,$q){
    if($op==='pdf')krq_download($q);
    if($op==='view'&&!current_user_can('manage_options')&&add_post_meta($id,'_krq_viewed',time(),true))krq_event($id,'Private link opened');
    if(!in_array($op,['accept','decline','change','stop'],true))return;
    krq_lock_record($id);$q=get_post_meta($id,'_krq',true);
    update_post_meta($id,'_krq_pause',1);
    if($op==='stop'){krq_event($id,'Reminders stopped');wp_send_json_success(true);}
    krq_need(krq_active($q)&&($op!=='accept'||!empty($q['official'])),'Please reload the latest quotation.');
    $q['status']=match($op){'accept'=>'Accepted','decline'=>'Declined',default=>'Changes requested'};
    $q['view']['pay']=false;$q['view']['title']=$q['status'];
    krq_save($id,$q);krq_mail($id,$q,true);
    if($op==='accept')krq_mail($id,$q);
    wp_send_json_success(true);
}
function krq_download($q){
    $x=$q['view'];$class='WPO\IPS\Vendor\Dompdf\Dompdf';
    krq_need(class_exists($class),'PDF unavailable. Use Print and Save as PDF.');
    $pdf=new $class();$pdf->set_option('isRemoteEnabled',false);$pdf->set_option('isPhpEnabled',false);
    $html='<meta charset="utf-8"><style>@page{margin:52px}body{font:11px/1.55 DejaVu Sans;color:#181817}header{padding:18px;background:#161615;color:white;letter-spacing:2px}h1{font-size:28px;letter-spacing:-1px;margin:20px 0 6px}section{border-top:1px solid #ccc;padding:12px 0;page-break-inside:avoid}strong{float:right}aside{background:#f5f3ed;padding:14px;font-size:15px;page-break-inside:avoid}footer{margin-top:22px;border-top:2px solid #161615;padding-top:10px}p{overflow-wrap:break-word}</style><header>QUOTATION &nbsp; / &nbsp; SERVICE CONCIERGE</header><h1>'.esc_html($x['title']).'</h1>'.esc_html($x['ref'].' · Revision '.($q['revision']??1).' · Valid through '.gmdate('j M Y H:i',$x['expires']).' UTC').'<p>Prepared for '.esc_html(trim($q['name'].' '.$q['company'])).'</p><p>'.esc_html($x['a']['Goal']??'').'</p>';
    foreach($x['lines'] as [$t,$d,$p,$m])$html.='<section><strong>'.($p?'US$'.number_format($p).($m?' / month':''):'By discussion').'</strong><b>'.esc_html($t).'</b><br>'.esc_html($d).'</section>';
    if($x['once']||$x['month'])$html.='<aside>'.($x['once']?'One-time subtotal &nbsp; US$'.number_format($x['once']):'').($x['month']?'<br>Monthly &nbsp; US$'.number_format($x['month']):'').'</aside>';
    foreach($x['notes'] as $note)$html.='<p>'.esc_html($note).'</p>';
    foreach(['Website comparison'=>['Research website','Competitor domain 1','Competitor domain 2','Competitor domain 3','Competitor domain 4'],'Social comparison'=>['Your brand','Competing brand 1','Competing brand 2','Competing brand 3','Competing brand 4','First platform','Second platform']] as $title=>$fields){
 if(empty($x['a'][$fields[4]]))continue;
 $html.='<h3>'.$title.'</h3>';foreach($fields as $label)if(!empty($x['a'][$label]))$html.='<div><b>'.$label.'</b> &nbsp; '.esc_html($x['a'][$label]).'</div>';
 }
 $pdf->loadHtml($html.'<footer>Service Concierge &nbsp; / &nbsp; Digital Strategist &nbsp; / &nbsp; '.esc_html(dpsc_inbox()).'</footer>','UTF-8');$pdf->setPaper('A4');$pdf->render();
    $bytes=$pdf->output();
    if(!headers_sent()){
        nocache_headers();header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.sanitize_file_name($x['ref']).'.pdf"');
    }
    echo $bytes;exit;
}
function krq_reminders($id,$q){
    if(empty($q['remind'])||$q['status']!=='Quote requested')return;
    foreach([2,7,12] as $day)wp_schedule_single_event(time()+$day*DAY_IN_SECONDS,'krq_reminder',[$id,$day]);
}
add_action('krq_reminder',function($id,$day){
    $q=get_post_meta($id,'_krq',true);
    if(!$q||empty($q['remind'])||!krq_active($q)||get_post_meta($id,'_krq_pause',true)||!get_option('krq_follow',false)||$q['view']['expires']<=time()||!in_array($q['status'],['Quote requested','Issued'],true))return;
    if(!add_post_meta($id,'_krq_sent_'.$day,time(),true))return;
    $q['view']['title']=[2=>'Questions about your quote?',7=>'Your quote is ready to review',12=>'Your quote expires soon'][$day];
    krq_mail($id,$q);
},10,2);

<?php
defined("ABSPATH")||exit;

function krq_fx(){
 $f=get_option('krq_fx',[]);
 if(($f['time']??0)<time()-86400&&!get_transient('krq_retry')){
 set_transient('krq_retry',1,1800);$x=json_decode(wp_remote_retrieve_body(wp_remote_get('https://open.er-api.com/v6/latest/USD',['timeout'=>4])),true);
 if(($x['rates']['TTD']??0)>0&&($x['rates']['JMD']??0)>0){$f=['time'=>$x['time_last_update_unix'],'TTD'=>$x['rates']['TTD'],'JMD'=>$x['rates']['JMD']];update_option('krq_fx',$f,false);}}
 return ($f['time']??0)>time()-604800?$f:[];
}
function krq_need($yes,$msg='Please review your selections.'){if(!$yes)throw new Exception($msg);}
function krq_calc($s,$a,$preview=false){
 $c=krq_catalog();$r=krq_rates();$s=array_values(array_unique($s));krq_need(count($s)>0&&!array_diff($s,array_slice(array_keys($c),0,29)));
 $has=function($keys)use(&$s){return array_intersect($s,explode(' ',$keys));};$build=$has('site store eco');$extra=$has('checkout booking delivery follow seo flow tool dash');$event=$has('work speak train');
 krq_need(count($build)<=1&&count($event)<=1);
 if(!$preview&&$extra&&!$build)krq_need(wp_http_validate_url($a['Website']??''),'Please enter the full link to your existing website.');
 if($event)krq_need(in_array($a['Format']??'',['Online','In person'],true));
 if($has('monthly intel eco')||count($has('audience search social ai'))===4){if(!$has('monthly intel eco'))$s[]='intel';$s=array_diff($s,$has('monthly')?['intel','audience','social','search','ai']:($has('intel')?['audience','social','search','ai']:['audience','social']));}
 $included = $build ? array_intersect($extra, krq_inclusions()[reset($build)] ?? []) : [];
 $s = array_diff($s, $included);
 $lines=[];$once=$month=0;$pay=true;$notes=[];
 foreach($s as $k){$p=$r[$k];$desc=$c[$k][3];
    if($k==='site')$desc='Design and development of a mobile-friendly business website with service pages and an enquiry path. The listed integrations are itemised separately.';
    if($k==='search')$desc='Interactive research for one domain covering search terms, landing pages and estimated traffic sources.';
    if($k==='seo')$desc.=' Focus — '.($a['Visibility focus']??'Search and AI visibility').'.';
    if($k==='monthly')$desc.=' Meeting schedule — '.($a['Meeting frequency']??'Once a month').'.';
 if(in_array($k,['work','speak'])&&$a['Format']==='In person')$p=$r['travel'.$k];
 if($k==='train')$p=null;
 if($k==='monthly'){$p=$r[match($a['Meeting frequency']??''){'Weekly'=>'monthly4','Twice a month'=>'monthly2',default=>'monthly'}];$month=$p;}else $once+=$p??0;
 if(!in_array($k,['plan','audience','social','search','ai','intel','one'],true))$pay=false;
 if(in_array($k,$build)&&$included)$desc.=' Included in this scope: '.implode(', ',array_map(fn($v)=>$c[$v][2],$included)).'.';
 $lines[]=[$c[$k][2],$desc,$p,$k==='monthly'];}
 $review = $build ? krq_scope_costs($a,$lines,$once,$notes) : [];
 if ($build) $notes[]='Starting estimate only. The official quotation will confirm deliverables, timing and any additional costs.';
 if (in_array('train',$s,true) && ($month || $once)) $notes[]='Private training is priced separately and excluded from the amounts shown.';
 if($event)$notes[]='Professional fee only. The organiser separately covers airfare, accommodation, ground transport and agreed travel expenses where applicable. Dates are subject to confirmation.';
 if($build||$extra)$notes[]='We’ll confirm the build scope, integrations and any third-party costs before work begins.';
 if($has('podcast banner feature campaign'))$notes[]='All sponsored placements require approval. Outlets and availability are discussed privately.';
 if(($a['Research scope']??'')==='Compare competitor websites' && $has('search intel monthly')){
    $pay=false;$notes[]='Website benchmarking compares your domain with four competitors. I’ll confirm the fee separately. The amount shown covers the base research only.';
 }
 if(!defined('DPSC_ENABLE_PAYPAL')||DPSC_ENABLE_PAYPAL!==true||empty(get_option('woocommerce-ppcp-data-common',[])['merchant_connected'])||!empty(get_option('woocommerce-ppcp-data-common',[])['use_sandbox']))$pay=false;$corp=krq_team($s);if(!$pay&&!$corp)$notes[]='We’ll finalise the scope by email before I send your official quotation.';if(!$pay&&$corp)$notes[]='We’ll finalise the details by email or discovery call. I’ll then send your official quotation.';
 return compact('review','included','lines','once','month','pay','notes','a','corp')+['fx'=>krq_fx()];
}
add_action('init',function(){register_post_type('krq_record',['public'=>false,'show_ui'=>false,'supports'=>['title']]);});
function krq_key($id){return $id.'.'.hash_hmac('sha256','krq/'.$id,wp_salt());}
function krq_save($id,$q){krq_need(update_post_meta($id,'_krq',wp_slash($q))!==false,'Could not save this update. Please reload.');krq_record_change($id,$q);}
function krq_link($id){return home_url('/get-a-quote/#quote='.krq_key($id));}
function krq_mail($id,$q,$owner=false){
 $x=$q['view'];$h='<div style="margin:auto;max-width:600px;font:16px/1.6 Inter,Arial,sans-serif;color:#111111"><div style="background:#111111;color:white;padding:24px;letter-spacing:3px">QUOTATION &nbsp; / &nbsp; SERVICE CONCIERGE &nbsp; / &nbsp; KR-'.$id.'</div><div style="padding:24px;background:#F4F2ED"><h2>'.esc_html($x['title']).'</h2><p>'.esc_html($q['name'].' · '.$q['company']).'</p>';
 if(!$owner){
     $h.='<p style="border-bottom:1px solid #aaa;padding-bottom:18px">'.esc_html($x['a']['Goal']??'').'</p>';
     if($q['status']==='Paid')$h.='<p>Thank you. I’ll follow up by email to arrange the next steps. Your payment reference is '.esc_html($q['capture']??'').'.</p>';
     if($q['status']==='Accepted')$h.='<p>Thank you for accepting the quotation. I’ll get in touch to confirm the start date and payment arrangements.</p>';
 }
 foreach($x['lines'] as [$t,$d,$p,$m])$h.='<p style="border-bottom:1px solid #d9d7d0;padding:12px 0"><b>'.esc_html($t).' · '.($p?'US$'.number_format($p).($m?' / month':''):'Private quote after discussion').'</b><br>'.esc_html($d).'</p>';
 if ($x['month']) $h.='<h3>Monthly advisory · US$'.number_format($x['month']).' / month</h3>';
 if($x['once'])$h.='<h3>One-time subtotal · US$'.number_format($x['once']).'</h3>';
 foreach($x['notes'] as $n)$h.='<p>'.esc_html($n).'</p>';
 if($owner){$h.='<b>'.esc_html($q['email'].' · '.$q['status']).'</b>';foreach($x['a'] as $k=>$v)$h.='<br>'.esc_html($k.' — '.$v);}
 if(!$owner&&krq_active($q)&&krq_call_url($id,$q))$h.='<p><a href="'.esc_url(krq_call_url($id,$q)).'">Book a discovery call</a></p>';
 $h.='<p><a style="display:inline-block;background:#111111;color:white;padding:14px 20px" href="'.esc_url(krq_link($id)).'">'.($x['pay']&&$q['status']!=='Paid'?'Review & pay in USD':'View details').' →</a></p>Link valid through '.gmdate('j M Y H:i',$x['expires']).' UTC. Reply to this email with any questions.</div></div>';
 if(!$owner&&!empty($q['remind']))$h.='<p>You can turn off reminders on your private quote page.</p>';
 $ok=wp_mail($owner?dpsc_inbox():$q['email'],($owner?$q['status'].' · ':'').'Service Concierge | '.$x['title'].' KR-'.$id,$h,['Content-Type: text/html; charset=UTF-8','Reply-To: '.($owner?$q['email']:dpsc_inbox())]);
krq_event($id,($owner?'Owner':'Customer').($ok?' email accepted by mailer':' email failed'));
 return $ok;
}

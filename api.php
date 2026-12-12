<?php
defined('ABSPATH')||exit;
function krq_limit($k,$n){$k='krql'.md5($k);$v=(int)get_transient($k);krq_need($v<$n,'Too many requests. Please try again in an hour.');set_transient($k,$v+1,3600);}
function krq_api(){
 try{
 krq_need($_SERVER['REQUEST_METHOD']==='POST'&&($_SERVER['HTTP_X_KRQ']??'')==='1'&&($_SERVER['HTTP_ORIGIN']??'')===home_url()&&empty($_POST['fax']));
 $b=wp_unslash($_POST);$op=$b['op']??'';$ip=$_SERVER['REMOTE_ADDR'];krq_limit(($op==='summary'?'summary':'all').$ip,$op==='summary'?360:150);
 if(in_array($op,['begin','select'],true)){krq_track($op,$b,[$b['items']??'']);wp_send_json_success(true);}if(in_array($op,['summary','preview','save'],true)){
 $s=explode(',',$b['items']);$a=[];foreach((array)($b['answers']??[]) as $k=>$v)if(is_string($v)&&count($a)<48)$a[sanitize_text_field($k)]=mb_substr(sanitize_text_field($v),0,550);
 if ($op==='summary') {
        if (empty($a['Format'])) $a['Format']='Online';
        $price=krq_calc($s,$a,true);
        wp_send_json_success(array_intersect_key($price,array_flip(['once','month','fx','included','review'])));
    }
    krq_need(!empty($a['Goal']),'Tell me what you want to achieve.');krq_groups($s,$a);$x=krq_calc($s,$a);$x['title']=$x['pay']?'Your quotation':(($x['month']||$x['once'])?'Your preliminary estimate':'Your training brief');
 $message=$x['a']['Message']??'';unset($x['a']['Message']);$x['stamp']=hash_hmac('sha256',wp_json_encode(array_diff_key($x,['fx'=>1])+[]),wp_salt());if($op==='preview'){krq_track('preview',$b,$s);wp_send_json_success($x);}
 krq_need(hash_equals($x['stamp'],$b['stamp']??''),'Pricing has changed. Please review your selections again.');
 $name=mb_substr(sanitize_text_field($b['name']),0,90);$company=mb_substr(sanitize_text_field($b['company']??''),0,120);$email=sanitize_email($b['email']);krq_need($name&&is_email($email),'Check your name and email.');krq_limit('send'.$ip,12);krq_limit('recipient'.strtolower($email),4);
 if(($b['intent']??'')==='call')krq_need($x['corp']&&!empty($company),'Enter your organisation for a corporate discovery call.');if($message)$x['a']['Message']=$message;$status=match($b['intent']??''){'call'=>'Discovery requested','ask'=>'Contact requested','pay'=>'Checkout requested',default=>'Quote requested'};
 $dedupe='krq_submission_'.hash_hmac('sha256',wp_json_encode([$b['journey']??'', $email,$name,$company,$status,$message,$x['stamp']]),wp_salt());
 $existing=(int)get_transient($dedupe);
 if($existing && get_post_status($existing)==='private'){
    $stored=get_post_meta($existing,'_krq',true);
    if($stored && hash_equals($stored['email'],$email)&&$stored['status']===$status)wp_send_json_success(krq_present($existing,$stored,$stored['view'])+['key'=>krq_key($existing)]);
 }
 $id=wp_insert_post(['post_type'=>'krq_record','post_status'=>'private','post_title'=>'Service enquiry '.wp_generate_uuid4()]);krq_need($id);$x['expires']=time()+14*DAY_IN_SECONDS;$x['ref']='KR-'.$id;
 $q=compact('name','email','company','status')+['view'=>$x];$q['services']=$s;$q['intent']=$status;
 $q['v3']=true;$q['crm']=!empty($b['crm'])&&get_option('krq_crm',false);
 $q['remind']=!empty($b['remind'])&&get_option('krq_follow',false)&&$status==='Quote requested';
 $q['journey']=substr(hash_hmac('sha256',$b['journey']??'',wp_salt()),0,32);
 $q['internal']=current_user_can('manage_options');
 if($q['internal'])$q['crm']=$q['remind']=false;
 krq_save($id,$q);set_transient($dedupe,$id,300);krq_reminders($id,$q);krq_track('saved',$b,$b['items']);$x=krq_present($id,$q,$x);$x['callUrl']=krq_call_url($id,$q);$sent=krq_mail($id,$q);krq_mail($id,$q,true);wp_send_json_success($x+['key'=>krq_key($id),'sent'=>$sent]);}
 $key=$b['key']??'';if($op==='capture'&&!empty($b['state'])&&!empty($b['order'])){$saved=get_transient('krqr_'.hash('sha256',$b['state'].'|'.$b['order']));if($saved)$key=krq_key((int)$saved);}
 $id=absint(explode('.',$key,2)[0]);krq_need($id&&hash_equals(krq_key($id),$key)&&get_post_status($id)==='private','This link is invalid. Please request a new quote.');
 $q=get_post_meta($id,'_krq',true);$x=$q['view'];$x['callUrl']=krq_call_url($id,$q);$x['corp']=!!$x['callUrl'];if(!$x['corp'])$x['notes']=str_replace('email or discovery call','email',$x['notes']);krq_need(($x['expires']??0)>time(),'This link has expired. Start again for a current quote.');
 krq_customer($op,$id,$q);$x=krq_present($id,$q,$x);
 if($op==='view'||$q['status']==='Paid')wp_send_json_success($x+['key'=>$key,'paid'=>$q['status']==='Paid']);
 krq_need($x['pay']&&$x['once']>0&&!$x['month']&&in_array($op,['pay','capture'],true),'Checkout is unavailable for this enquiry.');
 krq_lock_record($id);
 $q=get_post_meta($id,'_krq',true);krq_need(!empty($q['view']['pay'])&&empty($q['capture'])&&$q['status']!=='Paid');$order=$q['order']??'';$o=$order?krq_pp('/'.$order):[];$fail='PayPal could not confirm this payment. Please contact us with your reference before retrying.';
 if($op==='pay'&&(!$order||($o['status']??'')==='VOIDED'||($o['name']??'')==='RESOURCE_NOT_FOUND')){
 $state=hash_hmac('sha256','return'.$key.$order,wp_salt());$url=home_url('/get-a-quote/');$o=krq_pp('/', ['intent'=>'CAPTURE','purchase_units'=>[['reference_id'=>$x['ref'],'invoice_id'=>$x['ref'],'description'=>'Service Concierge services '.$x['ref'],'amount'=>['currency_code'=>'USD','value'=>sprintf('%.2f',$x['once'])]]],'payment_source'=>['paypal'=>['experience_context'=>['shipping_preference'=>'NO_SHIPPING','user_action'=>'PAY_NOW','return_url'=>$url.'?krpaid=1&state='.$state,'cancel_url'=>$url.'?krcancel=1']]]], 'krq-'.$id.'-'.substr(md5($order),0,12));
 krq_need(!empty($o['id']),'Unable to open PayPal. Your quote is saved. Please contact our team.');$q['order']=$order=$o['id'];$q['status']='Checkout started';set_transient('krqr_'.hash('sha256',$state.'|'.$order),$id,DAY_IN_SECONDS);krq_save($id,$q);}
 $merchant=get_option('woocommerce-ppcp-data-common',[])['merchant_id']??'';
$matches=static function($response)use($merchant,$order,$x){
 $units=$response['purchase_units']??[];$unit=$units[0]??[];
 return $merchant!=='' && ($response['id']??'')===$order && count($units)===1
 && ($unit['payee']['merchant_id']??'')===$merchant && ($unit['reference_id']??'')===$x['ref']
 && ($unit['invoice_id']??'')===$x['ref'] && ($unit['amount']['currency_code']??'')==='USD'
 && ($unit['amount']['value']??'')===sprintf('%.2f',$x['once']);
};
krq_need($matches($o),$fail);
if($op==='capture')krq_need($order===($b['order']??''),$fail);
if($op==='pay'&&in_array($o['status']??'',['CREATED','PAYER_ACTION_REQUIRED']))foreach($o['links'] as $l)if(in_array($l['rel'],['approve','payer-action'])&&str_starts_with($l['href'],'https://www.paypal.com/'))wp_send_json_success(['url'=>$l['href']]);
 if(($o['status']??'')==='APPROVED'){krq_need($op==='capture'&&$order===($b['order']??''),$fail);$o=krq_pp('/'.$order.'/capture',(object)[],'krqc-'.$order);if(!$matches($o))$o=krq_pp('/'.$order);}
 $u=$o['purchase_units'][0]??[];$p=$u['payments']['captures'][0]??[];
 krq_need($matches($o)&&count($u['payments']['captures']??[])===1&&!empty($p['id'])&&($o['id']??'')===$order&&($o['status']??'')==='COMPLETED'&&($u['reference_id']??'')===$x['ref']&&($p['status']??'')==='COMPLETED'&&$p['amount']['currency_code']==='USD'&&(float)$p['amount']['value']===(float)$x['once'],$fail);
 krq_settle($id,$q,'Paid',$p['id']);$x['pay']=false;$x['canRespond']=false;$x['editable']=false;$x['state']='Paid';wp_send_json_success($x+['key'=>$key,'paid'=>true]);
 }catch(Throwable $e){wp_send_json_error(get_class($e)==='Exception'?$e->getMessage():'Please check your answers and try again.');}}
add_action('wp_ajax_krq','krq_api');add_action('wp_ajax_nopriv_krq','krq_api');

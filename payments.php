<?php
defined('ABSPATH') || exit;

// An inbound notification only schedules a lookup. Never settle from its body.
function krq_queue_order($id,$delay=45){
    if(!wp_next_scheduled('krq_recheck',[$id])) wp_schedule_single_event(time()+$delay,'krq_recheck',[$id]);
}
add_filter('rest_post_dispatch',function($response,$server,$req){
    if($req->get_route()!=='/paypal/v1/incoming'||$req->get_method()!=='POST'||$response->get_status()>=300)return $response;
    $e=$req->get_json_params();$r=$e['resource']??[];
    $order=$r['supplementary_data']['related_ids']['order_id']??$r['id']??'';
    $ids=[];
    foreach(['_krq_order'=>$order,'_krq_capture'=>$r['supplementary_data']['related_ids']['capture_id']??$r['id']??''] as $key=>$v){
        if(is_string($v)&&preg_match('/^[A-Z0-9]{8,40}$/D',$v))$ids=array_merge($ids,get_posts(['post_type'=>'krq_record','post_status'=>'private','fields'=>'ids','numberposts'=>1,'meta_key'=>$key,'meta_value'=>$v]));
    }
    if(preg_match('/^KR-([0-9]+)$/D',(string)($r['invoice_id']??$r['purchase_units'][0]['reference_id']??''),$m))$ids[]=(int)$m[1];
    foreach(array_unique($ids) as $id)if(get_post_type($id)==='krq_record' && get_post_meta($id,'_krq_order',true))krq_queue_order($id,10);
    return $response;
},10,3);

function krq_payment_state($q,$o,$merchant){
    $x=$q['view'];$units=$o['purchase_units']??[];$u=$units[0]??[];
    $amount=number_format($x['once'],2,'.','');
    if(!$merchant||empty($q['order'])||($o['id']??'')!==$q['order']||count($units)!==1||
       ($u['payee']['merchant_id']??'')!==$merchant||($u['invoice_id']??'')!==$x['ref']||($u['reference_id']??'')!==$x['ref']||
       ($u['amount']['currency_code']??'')!=='USD'||($u['amount']['value']??'')!==$amount)return null;
    $caps=$u['payments']['captures']??[];
    if(!$caps)return ($o['status']??'')==='VOIDED'?['Voided','']:null;
    $c=$caps[0];
    if(count($caps)!==1||empty($c['id'])||(!empty($q['capture'])&&$q['capture']!==$c['id'])||
       ($c['amount']['currency_code']??'')!=='USD'||($c['amount']['value']??'')!==$amount)return null;
    $state=match($c['status']??''){
        'COMPLETED'=>($o['status']??'')==='COMPLETED'?'Paid':null,
        'REFUNDED'=>'Refunded','PARTIALLY_REFUNDED'=>'Partially refunded','PENDING'=>'Payment pending',
        'REVERSED'=>'Reversed','DECLINED','DENIED','FAILED'=>'Payment failed',default=>null};
    if(!$state)return null;
    if(in_array($q['status'],['Refunded','Reversed'],true)||($q['status']==='Partially refunded' && $state!=='Refunded')||($q['status']==='Paid'&&!in_array($state,['Refunded','Partially refunded','Reversed'],true)))return null;
    return [$state,$c['id']];
}
function krq_lock_record($id){
    $key='krq_lock_'.$id;
    if(get_option($key,PHP_INT_MAX)<time())delete_option($key);
    krq_need(add_option($key,time()+120,'',false),'This quote is being updated. Please try again shortly.');
    register_shutdown_function(static function()use($key){delete_option($key);});
}
function krq_settle($id,$q,$state,$capture){
    if($state===$q['status'])return;
    $q['status']=$state;
    if($capture)$q['capture']=$capture;
    $q['view']['title']=$state==='Paid'?'Payment received':$state;
    $q['view']['pay']=false;
    krq_save($id,$q);
    if($state==='Paid'){
        krq_mail($id,$q,true);
        krq_mail($id,$q);
    }
}
add_action('krq_recheck',function($id){
    if(get_post_type($id)!=='krq_record'||get_post_status($id)!=='private')return;
    try{
        krq_lock_record($id);
        $q=get_post_meta($id,'_krq',true);
        if(empty($q['order']))return;
        $o=krq_pp('/'.$q['order']);
        $state=krq_payment_state($q,$o,get_option('woocommerce-ppcp-data-common',[])['merchant_id']??'');
        if($state)krq_settle($id,$q,...$state);
        if((!$state||$state[0]==='Payment pending') && !in_array($q['status'],['Paid','Refunded','Reversed','Partially refunded'],true)){
            $n=(int)get_post_meta($id,'_krq_attempt',true);
            if($n<9){update_post_meta($id,'_krq_attempt',$n+1);krq_queue_order($id,min(21600,120*(2**$n)));}
        }
    }catch(Throwable $e){krq_queue_order($id,180);}
});

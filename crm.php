<?php
defined('ABSPATH') || exit;
function krq_hs($path,$method='GET',$body=null){
    if(!is_callable(['Hubwoo','hubwoo_get_access_token']))throw new Exception('Connector unavailable');
    $token=Hubwoo::hubwoo_get_access_token();if(!$token)throw new Exception('Reconnect HubSpot');
    $args=['method'=>$method,'timeout'=>12,'redirection'=>0,'headers'=>['Authorization'=>'Bearer '.$token,'Content-Type'=>'application/json']];
    if($body!==null)$args['body']=wp_json_encode($body);
    $r=wp_remote_request('https://api.hubapi.com/crm/v3/objects/'.$path,$args);
    $status=(int)wp_remote_retrieve_response_code($r);
    if($status===404&&$method==='GET')return [];
    if($status<200||$status>=300)throw new Exception('HubSpot HTTP '.$status);
    return json_decode(wp_remote_retrieve_body($r),true)?:[];
}
add_action('krq_sync',function($id){
    $q=get_post_meta($id,'_krq',true);
    if(empty($q['crm'])||empty($q['v3'])||$q['status']==='Superseded'||!get_option('krq_crm',false))return;
    try{
        krq_lock_record($id);
        $x=$q['view'];$root=$q['root']??$id;
        $contact=krq_hs('contacts/'.rawurlencode($q['email']).'?idProperty=email');
        if(!$contact)$contact=krq_hs('contacts','POST',['properties'=>array_filter(['email'=>$q['email'],'firstname'=>explode(' ',$q['name'])[0],'company'=>$q['company']])]);
        if(empty($contact['id']))throw new Exception('Contact unavailable');
        $name='Service Concierge · KR-'.$root;
        $deal=get_post_meta($root,'_krq_deal',true);
        if(!$deal){
            $found=krq_hs('deals/search','POST',['filterGroups'=>[['filters'=>[['propertyName'=>'dealname','operator'=>'EQ','value'=>$name]]]],'limit'=>2]);
            if(!isset($found['total'])||$found['total']>1)throw new Exception('Check matching deals');
            $deal=$found['results'][0]['id']??'';
        }
        $status=$q['status'];$stage=match($status){'Paid','Accepted'=>'closedwon','Declined','Refunded','Reversed'=>'closedlost','Issued'=>'contractsent',default=>'qualifiedtobuy'};
        $props=['dealname'=>$name,'pipeline'=>'default','dealstage'=>$stage,'description'=>implode("
",[$x['ref'],$status,$q['company'],implode(', ',array_column($x['lines'],0)),$x['a']['Goal']??'', 'One-time USD '.$x['once'].' / Monthly USD '.$x['month'],'Expires '.gmdate('Y-m-d',$x['expires'])])];
        if($x['once'])$props['amount']=(string)$x['once'];
        if($deal)$res=krq_hs('deals/'.rawurlencode($deal),'PATCH',['properties'=>$props]);
        else $res=krq_hs('deals','POST',['properties'=>$props,'associations'=>[['to'=>['id'=>$contact['id']],'types'=>[['associationCategory'=>'HUBSPOT_DEFINED','associationTypeId'=>3]]]]]);
        if(empty($res['id']))throw new Exception('Deal unavailable');
        update_post_meta($root,'_krq_deal',$res['id']);krq_event($id,'HubSpot synced');
    }catch(Throwable $e){krq_event($id,'CRM sync requires review. Retry in Concierge.');}
});

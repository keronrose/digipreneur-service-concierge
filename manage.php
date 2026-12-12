<?php
defined('ABSPATH')||exit;
add_action('admin_post_krq_manage',function(){
    if(!current_user_can('manage_options'))wp_die('Access denied');
    $id=absint($_POST['record']??0);check_admin_referer('krq_manage_'.$id);
    $op=sanitize_key($_POST['task']??'');
    if(!$id && $op==='settings'){
        foreach(['crm','follow'] as $key)update_option('krq_'.$key,!empty($_POST[$key]),false);
    }else try{
        krq_need(get_post_type($id)==='krq_record'&&get_post_status($id)==='private');krq_lock_record($id);
        $q=get_post_meta($id,'_krq',true);
        if($op==='note')krq_event($id,'Internal · '.sanitize_textarea_field(wp_unslash($_POST['note']??'')));
        if($op==='pause'){update_post_meta($id,'_krq_pause',1);krq_event($id,'Reminders paused');}
        if($op==='sync'&&!empty($q['crm']))wp_schedule_single_event(time()+10,'krq_sync',[$id]);
        if($op==='check'&&!empty($q['order']))krq_queue_order($id,5);
        if($op==='resend'){krq_need($q['view']['expires']>time()&&$q['status']!=='Superseded');krq_mail($id,$q);}
        if(in_array($op,['issue','decline','extend','accept'],true)){
            krq_need(krq_active($q),'This record is closed or has a payment in progress.');
            if($op==='issue'){
                $desc=sanitize_textarea_field(wp_unslash($_POST['terms']??''));
                krq_need(mb_strlen($desc)>10,'Enter the approved scope, timing and terms first.');
                $next=$q;$x=&$next['view'];$x['once']=$x['month']=0;
                foreach($x['lines'] as $i=>&$line){
                    $fee=$_POST['price'][$i]??'';krq_need(ctype_digit((string)$fee)&&$fee>0&&$fee<=999999,'Enter a positive whole USD fee for each item.');
                    $line[2]=(int)$fee;$x[$line[3]?'month':'once']+=(int)$fee;
                }unset($line);
        $deposit=absint($_POST['deposit']??0);$min=absint($_POST['minimum']??0);$discount=absint($_POST['discount']??0);
        krq_need(!$discount||$discount<$x['once'],'The reduction must be less than the one-time total.');
        if($discount){$left=$discount;foreach($x['lines'] as &$line){if($line[3])continue;$cut=min($left,$line[2]-1);$line[2]-=$cut;$left-=$cut;if(!$left)break;}unset($line);krq_need(!$left,'Each line must retain a positive price.');$x['once']-=$discount;$desc.=' A US$'.number_format($discount).' reduction is included in the one-time prices shown.';}
        krq_need($min<=$x['once'],'The one-time total is below the stated minimum.');
        krq_need($deposit<=$x['once'],'The deposit exceeds the one-time total.');
        if($deposit)$desc.=' Deposit of US$'.number_format($deposit).'. Remaining one-time balance of US$'.number_format($x['once']-$deposit).'.';
        
                if(!empty($desc))$x['notes']=[$desc];$next['root']=$q['root']??$id;$next['revision']=($q['revision']??1)+1;$next['official']=true;$next['status']='Issued';
                $x['notes']=[$desc];$x['review']=[];$x['title']='Official quotation';$x['pay']=false;$x['expires']=time()+14*DAY_IN_SECONDS;
                $new=wp_insert_post(['post_type'=>'krq_record','post_status'=>'private','post_title'=>'Quotation '.wp_generate_uuid4()]);krq_need($new);
                $x['ref']='KR-'.$new;krq_save($new,$next);
                $q['status']='Superseded';$q['view']['pay']=false;$q['view']['title']='Replaced by a newer quotation';krq_save($id,$q);
                krq_event($id,'Replaced by KR-'.$new);krq_event($new,'Revision of KR-'.$id);krq_mail($new,$next);
            }else{
                if($op==='extend'){$q['view']['expires']=max(time(),$q['view']['expires'])+7*DAY_IN_SECONDS;krq_event($id,'Extended seven days');}
                else{krq_need($op!=='accept'||!empty($q['official']));$q['status']=$op==='accept'?'Accepted':'Declined';$q['view']['pay']=false;$q['view']['title']=$q['status'];}
                krq_save($id,$q);
            }
        }
    }catch(Throwable $e){wp_die(esc_html($e->getMessage()));}
    wp_safe_redirect(admin_url('admin.php?page=kr-quotes'));exit;
});
function krq_form($id){
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="krq_manage"><input type="hidden" name="record" value="'.(int)$id.'">';wp_nonce_field('krq_manage_'.$id);
}
function krq_controls($id,$q){
    echo '<p>Valid through '.esc_html(gmdate('j M Y H:i',$q['view']['expires'])).' UTC'.($q['view']['expires']<=time()?' · Expired':'').'</p>';echo '<hr><strong>Activity · revision '.intval($q['revision']??1).'</strong>';
    foreach(get_post_meta($id,'_krq_event',false) as $e)echo '<p>'.esc_html($e).'</p>';
    krq_form($id);echo '<input name="note" placeholder="Internal note"> ';
    $buttons=['note'=>'Save note','pause'=>'Pause reminders','resend'=>'Resend email'];
    if(!empty($q['order']))$buttons['check']='Recheck PayPal';
    if(!empty($q['crm']))$buttons['sync']='Retry CRM';
    if(krq_active($q)){$buttons+=['extend'=>'Extend 7 days','decline'=>'Mark declined'];if(!empty($q['official']))$buttons['accept']='Mark accepted';}
    foreach($buttons as $k=>$label)echo '<button type="submit" class="button" name="task" value="'.$k.'">'.$label.'</button> ';
    echo '</form>';
    if(!krq_active($q))return;
    echo '<details style="padding:16px 0"><summary>Prepare an official revision</summary>';krq_form($id);
    foreach($q['view']['lines'] as $i=>$l)echo '<p><label><input required type="number" min="1" max="999999" name="price['.$i.']" value="'.(int)$l[2].'"> USD '.($l[3]?'/ month ':'').esc_html($l[0]).'</label></p>';
    foreach(['minimum'=>'Minimum one-time total','discount'=>'One-time reduction applied in line order','deposit'=>'Deposit by separate invoice'] as $key=>$label)echo '<p><label>'.$label.' (USD) <input type="number" name="'.$key.'" min="0" max="999999" value="0"></label></p>';
    echo '<textarea name="terms" style="width:100%" rows="5" required minlength="11" placeholder="Confirm scope, exclusions, travel, delivery and payment terms. This replaces the estimate notes."></textarea><p><label><input required type="checkbox">I approve this revision and its delivery to the customer.</label></p><button class="button button-primary" name="task" value="issue">Issue and email new revision</button></form></details>';
}
function krq_overview(){
    $n=$value=$won=$paid=$open=$soon=$accepted=$monthly=0;
    $ids=get_posts(['post_type'=>'krq_record','post_status'=>'private','numberposts'=>-1,'fields'=>'ids']);
    foreach($ids as $id){$q=get_post_meta($id,'_krq',true);if(!empty($q['internal'])||empty($q['view'])||$q['status']==='Superseded')continue;
        $x=$q['view'];$n++;$value+=$x['once'];$monthly+=$x['month'];
        if(in_array($q['status'],['Paid','Accepted'],true)){$won+=$x['once'];$accepted++;}
        if($q['status']==='Paid'&&!empty($q['capture']))$paid+=$x['once'];
        if(krq_active($q)&&$x['expires']>time()){$open++;if($x['expires']<time()+3*DAY_IN_SECONDS)$soon++;}
    }
    echo '<h2>Quotation overview · all time</h2><p>Latest revisions only. One-time USD amounts exclude monthly fees. Paid excludes disputed or partially refunded records.</p><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:8px;margin-bottom:20px">';
    foreach(['Quotes'=>$n,'Quoted USD'=>$value,'Monthly quoted USD'=>$monthly,'Accepted USD'=>$won,'Paid USD'=>$paid,'Average USD'=>$n?round($value/$n):0,'Accepted %'=>$n?round(100*$accepted/$n):0,'Open'=>$open,'Expire within 3 days'=>$soon] as $label=>$v)echo '<div style="background:#171717;color:white;padding:20px">'.$label.'<p style="font-size:25px;margin:6px 0">'.number_format($v).'</p></div>';
    echo '</div>';krq_form(0);
    foreach(['crm'=>'HubSpot Sales pipeline','follow'=>'Optional reminders on days 2, 7 and 12'] as $k=>$label)echo '<label><input type="checkbox" name="'.$k.'" '.checked(get_option('krq_'.$k),1,false).'>'.$label.'</label> &nbsp; ';
    echo '<button class="button" name="task" value="settings">Save preferences</button><p>Only new requests with explicit consent are eligible. Pause reminders when a conversation starts.</p></form>';
}

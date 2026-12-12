<?php
defined('ABSPATH')||exit;
function krq_groups($s,&$a){
 $web=array_intersect($s,['search','intel','monthly']);$social=array_intersect($s,['social','intel','monthly','eco']);
 if($web){
  krq_need(in_array($a['Research scope']??'',['One website','Compare competitor websites'],true),'Select the website research scope.');
  $compare=$a['Research scope']==='Compare competitor websites';$seen=[];
  for($i=0;$i<=4;$i++){
   $key=$i?'Competitor domain '.$i:'Research website';if($i&&!$compare){unset($a[$key]);continue;}
   $raw=trim($a[$key]??'');$host=strtolower((string)parse_url(preg_match('~^https?://~i',$raw)?$raw:'https://'.$raw,PHP_URL_HOST));
   $host=preg_replace('/^www\./','',rtrim($host,'.'));
   krq_need(str_contains($host,'.')&&filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)&&!filter_var($host,FILTER_VALIDATE_IP),'Enter a valid domain for '.strtolower($key).'.');
   krq_need(!isset($seen[$host]),'Each website must be different. Check '.strtolower($key).'.');$seen[$host]=true;$a[$key]=$host;
  }
 }
 if($social){$seen=[];for($i=0;$i<=4;$i++){
  $key=$i?'Competing brand '.$i:'Your brand';$value=strtolower(preg_replace('/[\s@]+/u','',$a[$key]??''));
  krq_need($value!==''&&!isset($seen[$value]),'Enter your brand and four different competitors. Check '.strtolower($key).'.');$seen[$value]=true;
 }
 $platforms=['Instagram','Facebook','TikTok','YouTube','LinkedIn','X'];$first=$a['First platform']??'';$second=$a['Second platform']??'';
 krq_need(in_array($first,$platforms,true)&&$first!==$second&&in_array($second,array_merge($platforms,['','Just one platform']),true),'Choose one or two different social platforms.');
 }
}

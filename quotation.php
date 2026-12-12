<?php
defined('ABSPATH')||exit;
function krq_pp($path='', $data=null,$id=''){
 if(!defined('DPSC_ENABLE_PAYPAL') || DPSC_ENABLE_PAYPAL!==true)throw new Exception('Online payment is unavailable.');$a=get_option('woocommerce-ppcp-data-common');if(empty($a['merchant_connected'])||!empty($a['use_sandbox']))return [];
 $url='https://api-m.paypal.com';$t=get_transient('krq_access');
 if(!$t){$res=wp_remote_post($url.'/v1/oauth2/token',['headers'=>['Authorization'=>'Basic '.base64_encode($a['client_id'].':'.$a['client_secret'])],'body'=>'grant_type=client_credentials']);$t=json_decode(wp_remote_retrieve_body($res),true)['access_token']??'';if(!$t)return [];set_transient('krq_access',$t,240);}
 if($path==='')return ['ready'=>true];
 $args=['timeout'=>22,'headers'=>['Authorization'=>'Bearer '.$t,'Content-Type'=>'application/json','Prefer'=>'return=representation']];
 if($data!==null){$args['method']='POST';$args['body']=wp_json_encode($data);$args['headers']['PayPal-Request-Id']=$id;}
 $r=wp_remote_request($url.'/v2/checkout/orders'.rtrim($path,'/'),$args);return json_decode(wp_remote_retrieve_body($r),true)?:[];
}
function krq_catalog(){return json_decode(<<<'JSON'
{"plan": [50, "Plan 30 days of content", "Search-led Content Calendar", "Explore an interactive calendar for one market and up to three themes. Each topic connects a customer question or search trend to an angle for your next post."],
"audience": [150, "Understand who is likely to buy", "Audience Research Dashboard", "Compare audience segments by location, interests and online behaviour where data is available. Explore what each group searches for and where your business can reach them."],
"social": [149, "Compare competitors on social media", "Social Media Competitor Analysis", "Compare your brand with four competitors across up to two social platforms. Explore posting frequency, engagement and standout posts by topic and format in an interactive dashboard."],
"search": [295, "Research website traffic and competitors", "Search & Website Traffic Intelligence", "Explore the search terms, pages and estimated traffic sources for one website. Compare your domain with four competitors to see which searches, pages and topics set them apart. I’ll confirm the comparison scope separately."],
"ai": [250, "See how AI answers describe my business", "AI Visibility & Citation Audit", "Explore a sample of questions buyers ask. See which answers mention your brand, which competitors appear and which sources are cited. The dashboard records what appeared during the audit."],
"voice": [450, "Develop a consistent brand voice", "Founder Voice & Content Strategy", "I interview you about your experience and point of view, then use audience research to create a guide with themes, language and examples for your content."],
"intel": [695, "Explore my market in one dashboard", "Digital Intelligence Dashboard", "Bring audience research, your brand and four social competitors, one website’s search traffic and AI citations together. Compare the findings by topic and see where buyer interest overlaps with gaps in your visibility."],
"one": [300, "Work through a decision with us", "90-minute Digital Strategy Session", "Bring one challenge, such as choosing an online sales channel or reviewing a drop in traffic. We’ll examine the options together online and agree on your priorities. We arrange a time by email after payment."],
"site": [950, "Build or redesign a business website", "Business Website Development", "I design and build mobile-friendly pages that explain your services, establish credibility and bring in enquiries. Choose any additional functions below to see how they affect the estimate."],
"store": [1450, "Sell products or services online", "Ecommerce Website Development", "Give customers a catalogue, product pages and a checkout with an agreed payment method. I test the buying journey and show you how to manage the store."],
"eco": [2500, "Build an online store and train my team", "Digital Business Development & Training", "Combine ecommerce development, audience research and social benchmarking against four competitors, customer follow-up and an agreed custom tool. Four 90-minute sessions show your team how to manage and market the business."],
"checkout": [350, "Accept online payments", "Payments & Checkout Integration", "Connect an agreed payment provider and test the journey from a customer’s checkout through to payment confirmation."],
"booking": [350, "Let clients book online", "Appointment Booking Setup", "Set availability, connect your calendar and send booking confirmations so customers can reserve an available time without calling."],
"delivery": [450, "Calculate delivery at checkout", "Delivery & Logistics Integration", "Show delivery options and costs based on the customer’s location using agreed shipping rules or a supported logistics partner."],
"follow": [450, "Follow up with customers", "Customer Follow-up Setup", "Connect your sign-up form and agreed email or notification channels so interested visitors can opt in and receive your updates."],
"seo": [600, "Improve how buyers find my business", "SEO, AEO & GEO Implementation", "Improve page structure and internal links for search (SEO), answer buyer questions clearly (AEO) and make business facts easier for generative systems to interpret and cite (GEO). We agree on the pages and measures of progress first."],
"flow": [600, "Automate a repetitive process", "Business Process Automation", "Choose one workflow, such as moving a new enquiry into your CRM and notifying your team. I map the steps, connect the agreed systems and test the handoffs."],
"tool": [950, "Build an interactive website tool", "Custom Web Tools & AI Assistants", "Turn a task customers repeat into a calculator, assessment, quotation tool or assistant. We define the inputs, rules and customer result before development."],
"dash": [500, "Explore my business data interactively", "Custom Interactive Dashboard", "Bring your research or performance data into a dashboard with filters, charts and comparisons. Explore how results differ by market, channel or period, based on your available data."],
"systems": [750, "Review how my business systems connect", "Digital Systems Advisory", "Trace a customer journey from enquiry to fulfilment. See where information gets lost, tasks are duplicated or teams rely on manual work, and which changes deserve priority."],
"consult": [1500, "Plan a digital project with my leadership team", "Corporate Digital Consulting", "Work with decision makers to define the business problem, assess available data and agree on an implementation plan with responsibilities and milestones."],
"monthly": [1000, "Review performance with us each month", "Monthly Digital Strategy Advisory", "Use interactive audience, social benchmarking against four competitors, traffic and AI visibility reports to guide ongoing decisions. Choose how often we meet to review changes and agree on priorities."],
"train": [1500, "Train my team privately", "Private Team Training", "Tell me which roles need training and what they should be able to do afterwards. I’ll scope the exercises, session count and delivery format before quoting."],
"work": [1500, "Host a practical workshop", "Public or Partner Workshop", "Choose a skill your audience wants to practise. I build a guided session around examples and exercises relevant to your members or event attendees."],
"speak": [1250, "Invite a speaker to speak", "Keynote Speaking", "Share the event theme, audience and date. I’ll shape the talk around the decisions your audience faces and confirm availability before booking."],
"podcast": [250, "Sponsor a podcast episode", "Podcast Sponsorship", "Place an agreed sponsor message and link in one episode. We confirm the message, audience fit and publishing date before booking."],
"banner": [200, "Promote an offer with a website banner", "Website Banner Placement", "Run a linked banner for 30 days. We confirm the placement, artwork, destination and available dates before booking."],
"feature": [500, "Discuss a sponsored feature", "Sponsored Interview or Feature", "Tell me the story and intended audience. We’ll discuss a suitable outlet and format for a disclosed paid feature, subject to editorial approval."],
"campaign": [1500, "Coordinate a campaign across channels", "Multi-Placement Brand Campaign", "Plan a mix of sponsored placements around one objective. We confirm the channels, formats, schedule and availability before you commit."],
"travelwork": [2250, "", "In-person workshop fee", ""],
"travelspeak": [2000, "", "In-person keynote fee", ""],
"series": [2500, "", "Private series reference", ""],
"monthly2": [1750, "", "Twice monthly", ""],
"monthly4": [2500, "", "Weekly", ""]}
JSON,true);}
function krq_rates(){return get_option('krq_rates',[])+array_map(fn($r)=>$r[0],krq_catalog());}

require __DIR__.'/groups.php';
require __DIR__.'/scope.php';
foreach(['payments','lifecycle','crm','manage'] as $module)require __DIR__.'/'.$module.'.php';
require __DIR__.'/demand.php';require __DIR__.'/logic.php';require __DIR__.'/corporate.php';require __DIR__.'/api.php';
add_filter('template_include',function($t){return is_page('get-a-quote') && has_shortcode(get_post_field('post_content', get_queried_object_id()), 'kr_concierge')?__DIR__.'/page.php':$t;},99);
add_shortcode('kr_concierge',function(){
 $cat=array_map(fn($v)=>array_slice($v,1),array_slice(krq_catalog(),0,29));
 return '<div id="desk" data-contact="'.esc_attr(dpsc_inbox()).'" data-pdf="'.(int)class_exists('WPO\IPS\Vendor\Dompdf\Dompdf').'" data-reminders="'.(int)get_option('krq_follow',false).'" data-crm="'.(int)get_option('krq_crm',false).'" data-scope="'.esc_attr(wp_json_encode(krq_scope_fields())).'" data-services="'.esc_attr(wp_json_encode($cat)).'" data-api="'.esc_url(admin_url('admin-ajax.php')).'"><noscript>Enable JavaScript to create your quotation .</noscript></div>';
});
add_action('admin_menu',function(){add_menu_page('Service Concierge','Concierge','manage_options','kr-quotes','krq_admin','dashicons-clipboard',27);});
function krq_admin(){
 if(!current_user_can('manage_options'))return;krq_report(); krq_overview();krq_scope_admin();
 echo '<div class="wrap"><h2>Manage services &amp; enquiries</h2><p><a href="'.esc_url(home_url('/get-a-quote/')).'">Open concierge ↗</a> · Quotes are held for 14 days. Rates apply to new quotes only.</p>';
 if(isset($_POST['krprice'])){check_admin_referer('krq_rates');$r=krq_rates();foreach($r as $k=>$v)if(isset($_POST['krprice'][$k]))$r[$k]=max(50,min(999999,absint($_POST['krprice'][$k])));update_option('krq_rates',$r,false);echo '<p>Rates saved.</p>';}
 echo '<details><summary style="cursor:pointer;padding:16px;background:white"><strong>Service index & USD pricing</strong> · Team training rates are private references.</summary><form method="post">';wp_nonce_field('krq_rates');$r=krq_rates();foreach(krq_catalog() as $k=>$v)echo '<p><label><input type="number" min="50" name="krprice['.$k.']" value="'.$r[$k].'"> '.esc_html($v[2]).'</label></p>';submit_button('Save rates');echo '</form></details><h2>Requests & payments</h2>';
 $page=max(1,absint($_GET['paged']??1));$list=new WP_Query(['post_type'=>'krq_record','post_status'=>'private','posts_per_page'=>25,'paged'=>$page]);
 if(!$list->post_count)echo '<p>Requests will appear here when someone saves a quote or asks to get in touch.</p>';
 foreach($list->posts as $post){$id=$post->ID;$q=get_post_meta($id,'_krq',true);if(!$q)continue;$v=$q['view'];echo '<details style="background:white;padding:18px;margin:8px 0"><summary style="cursor:pointer"><strong>'.esc_html('KR-'.$id.' · '.$q['name'].' · '.$q['company'].' · '.$q['status']).'</strong> · '.esc_html($post->post_date).' · USD '.$v['once'].' + '.$v['month'].'/mo</summary><p><a href="mailto:'.esc_attr($q['email']).'?subject=KR-'.$id.'">'.esc_html($q['email']).'</a> · <a href="'.esc_url(krq_link($id)).'">View private quote</a> '.esc_html($q['capture']??'').'</p>';
 foreach($v['lines'] as $l)echo '<p><b>'.esc_html($l[0]).'</b> '.esc_html($l[2]??'Private').'</p>';foreach($v['a'] as $k=>$a)echo '<p>'.esc_html($k.' — '.$a).'</p>';krq_controls($id,$q);echo '</details>';}
 echo wp_kses_post(paginate_links(['total'=>$list->max_num_pages,'current'=>$page])).'</div>';}

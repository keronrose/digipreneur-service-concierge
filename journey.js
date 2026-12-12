(()=>{
const $=s=>document.querySelector(s),D=$('#desk'),C=JSON.parse(D.dataset.services),U=$('#kr-unit'),params=new URLSearchParams(window.krqEntry?.search||location.search),esc=t=>String(t??'').replace(/[&<>"']/g,x=>`&#${x.charCodeAt(0)};`),paths=[['Understand my market','Audience profiles, website benchmarks, social competitors and AI citations','plan audience social search ai voice intel one'],['Build my digital presence','Websites, ecommerce, payments and booking','site store eco extra'],['Develop my team','Consulting, ongoing strategy and private training','systems consult monthly train'],['Book a speaker','Speaking, workshops and training for teams','work speak train'],['Promote my brand','Sponsorship, interviews and brand campaigns','podcast banner feature campaign'],
['Grow my business','Search, AI visibility, content strategy and advisory','seo plan voice search ai monthly one'],
['Automate my business','Workflows, custom software and dashboards','flow tool dash follow booking'],
['Help me choose','Describe your challenge to narrow the options','one systems consult']
],extras='checkout booking delivery follow seo flow tool dash'.split(' ');
C.extra=['Improve a website I already have','','Add individual features to an existing website.'];let items=[],answers={},stage=0,route=0,quote=null,intent='',busy=false;
const has=s=>s.split(' ').some(k=>items.includes(k)),button=(id,t,cl='')=>`<button type="button" data-go="${id}" class="${cl}">${t}</button>`,next=(t='Continue')=>`<button class="cta">${t} <span>↗</span></button>`,list=(a,f)=>a.map(f).join(''),field=(k,label,options,optional=false)=>`<label>${label}${optional?' <small>Optional</small>':''}${options instanceof Array?`<select name="${k}" ${optional?'':'required'}><option value="">Select one</option>${list(options,v=>`<option ${answers[k]===v?'selected':''}>${v}</option>`)}</select>`:`<input name="${k}" maxlength="240" ${optional?'':'required'} type="${k==='Email'?'email':k==='Website'?'url':'text'}" placeholder="${options||''}" value="${esc(answers[k])}">`}</label>`,notice=m=>{$('#kr-alert').textContent=m;if(m)$('#kr-alert').scrollIntoView({block:'center'})};
function card(k){let [name,,desc]=C[k],on=items.includes(k);return button('pick:'+k,`<div><strong>${name}</strong><p>${desc}</p></div><i>${on?'✓':'+'}</i>`,on?'option on':'option').replace('<button',`<button aria-pressed="${on}"`)}
const scopeQuestions=JSON.parse(D.dataset.scope);
const labels={Pages:'How many pages do you need?',Products:'How many products will you list?',Migration:'What needs to move from your current site?',Content:'Is the website copy ready?',Training:'What support do you need at launch?',Timeline:'When do you want to launch?'};
let estimateTimer, estimateVersion=0;
function estimate(){
    clearTimeout(estimateTimer);
    const seq=++estimateVersion, panel=D.querySelector('#krq-subtotal');
    if(!panel || !selected().length) return;
    panel.textContent='Calculating…';
    estimateTimer=setTimeout(async()=>{
        try {
            const r=await api('summary');
            if(seq!==estimateVersion || !panel.isConnected)return;
            const currency=r.fx?.[U.value]?U.value:'USD';
            const money=n=> (currency==='USD'?'':'≈ ')+currency+' '+Math.round(n*(r.fx?.[currency]||1)).toLocaleString('en-US');
            const totals=[r.once?money(r.once):'',r.month?money(r.month)+' / month':''].filter(Boolean);
            panel.textContent='';
            const title=document.createElement('strong');
            title.textContent=totals.join(' + ')||'Private quotation';
            panel.append(title);
            const inc=Object.values(r.included||{}).map(k=>C[k][1]);
            const extra=[answers['Research scope']==='Compare competitor websites'?'Benchmarking quoted separately.':'',inc.length?'Included — '+inc.join(', '):'',has('train')?'Training quoted separately.':'',r.review?.length?'Additional scope pending review.':'',has('work speak')&&!answers.Format?'Online rate shown.':'',has('monthly')&&!answers['Meeting frequency']?'One meeting per month shown.':'',currency!=='USD'?'Payment in USD.':''].filter(Boolean);
            if(extra.length) panel.append(document.createTextNode(extra.join(' ')));
        }catch(e){if(seq===estimateVersion)panel.textContent='Review your selections to see pricing.';}
    },320);
}
function details(){let s=field('Goal','What would you like to achieve?','Tell me about your business and the result you want');
if(has('plan audience search social ai intel voice eco monthly'))s+=field('Market','Which market should I focus on?','e.g. Trinidad & Tobago');
if(has('search intel monthly')){
    s+=field('Research scope','Which websites should the research cover?',['One website','Compare competitor websites']);
 s+=field('Research website','Your website for this research','example.com');
 s+='<div id="kr-domains" class="kr-five"><strong>Website comparison</strong><p>Your website and four competitors make up the five businesses in this comparison.</p>'+[1,2,3,4].map(n=>field('Competitor domain '+n,'Competitor '+n+' · domain','competitor'+n+'.com')).join('')+'</div>';
}
if(has('seo'))s+=field('Visibility focus','Where do you want to improve visibility?',['Search rankings (SEO)','Direct answers (AEO)','Generative AI citations (GEO)','All three']);
if(has('audience intel monthly'))s+=field('Buyer group','Who are you trying to reach?','Customers, market segments or buying decisions',true);
if(has('dash'))s+=field('Data sources','Which results should your dashboard compare?','For example, traffic and enquiries by market');
if(has('plan'))s+=field('Themes','What should your content cover?','Up to three topics');
if(has('social intel monthly eco'))s+='<div class="kr-five"><strong>Social media comparison</strong><p>Enter your brand and four competing brands. Use the name each business uses on social media.</p>'+field('Your brand','Your brand','Your business name')+[1,2,3,4].map(n=>field('Competing brand '+n,'Competitor '+n+' · brand name','Business name')).join('')+field('First platform','Social platform',['Instagram','Facebook','TikTok','YouTube','LinkedIn','X'])+field('Second platform','Second platform',['Just one platform','Instagram','Facebook','TikTok','YouTube','LinkedIn','X'],true)+'</div>';
if(has('one'))s+=field('Focus','What should we cover in your 90 minutes?',['Ecommerce and payments','Marketing and content','Search and AI','Digital systems','A mix of topics']);
if((!has('search monthly intel')||has('extra site store eco ai')||selected().some(k=>extras.includes(k)))&&(has('extra site store eco search ai intel')||selected().some(k=>extras.includes(k))))s+=field('Website','Current website','https://example.com',!(has('extra search')||selected().some(k=>extras.includes(k))&&!has('site store eco')));
if(has('site store eco extra'))s+=field('Platform','What are you working with?',['No site yet','WordPress','Shopify','Another platform','I’m not sure'].slice(has('extra')?1:0))+field('Scope','How much needs to be built or moved?','Pages, products, integrations or a process you want to improve');
if(has('site store eco')){
    for(const [key,choices] of Object.entries(scopeQuestions))s+=field(key,labels[key],choices);
    s+=field('Integrations','Which platforms need to connect?','For example, payment provider or CRM',true);
    if(answers.Timeline==='Specific launch date')s+=field('Launch date','Requested launch date','Day, month and year',true);
}
if(has('systems consult monthly train'))s+=field('Team','Who will be involved?','Team size and roles');
if(has('monthly'))s+=field('Meeting frequency','How often should we meet?',['Once a month','Twice a month','Weekly']);
if(has('train work speak')){s+=field('Format','How will I join you?',['Online','In person'])+'<div id="venue"></div>'+field('Audience','Who is attending?','Audience and estimated numbers')+field('Schedule','When and for how long?','Date, time zone and duration, or flexible');if(has('train'))s+=field('Sessions','How many sessions?',['One','A series','Let’s discuss']);s+=field('Topic approach','Do you have a topic in mind?',['I have a topic','Help me decide','Choose from the suggested topics'])+'<div id="topic"></div><a target="_blank" rel="noopener" href="?topics='+(has('train')?'team':'public')+'">Explore the training topics ↗</a><p>Opens in a new tab. Your answers stay here.</p>'}
if(has('podcast banner feature campaign'))s+=field('Campaign','Who do you want to reach, and when?','Audience, campaign dates and brand');return s}
const topics=team=>[...(team?['AI workflows for teams|Map repetitive work and introduce human review.','Performance reporting|Turn search and social metrics into decisions.']:['Building a digital presence|Choose the channels that help people discover you.','Digital monetisation|Explore ways to earn from an audience.']),'Search and AI visibility|Understand how search engines and AI find your business.','Ecommerce and payments|Plan checkout, fulfilment and customer follow-up.','Audience research and content strategy|Use customer questions and competitor data to plan content.'];
function benchmarkFields(){
 const group=D.querySelector('#kr-domains');if(!group)return;
 const show=answers['Research scope']==='Compare competitor websites';group.style.display=show?'grid':'none';
 group.querySelectorAll('input').forEach(input=>{input.disabled=!show;if(!show){delete answers[input.name];input.value=''}});
}
function conditional(){benchmarkFields();if(!$('#topic'))return;$('#venue').innerHTML=answers.Format==='In person'?field('Location','Where will the event take place?','City and country')+'<p>Travel and accommodation are covered separately by the organiser.</p>':'';$('#topic').innerHTML=answers['Topic approach']==='I have a topic'?field('Topic','What is your topic?','Proposed title or theme'):answers['Topic approach']==='Choose from the suggested topics'?field('Topic','Choose a topic',topics(has('train')).map(t=>t.split('|')[0])):''}


const selected=()=>items.filter(k=>k!=='extra'),price=(n,m=false)=>{if(!n)return 'After discussion';const code=quote.fx?.[U.value]?U.value:'USD';return (code==='USD'?'':'≈ ')+code+' '+Math.round(n*(quote.fx?.[code]||1)).toLocaleString('en-US')+(m?' / month':'')},pickGroup=()=>route===1&&has('site store eco extra'),summary=()=>`<aside><div class="tag">Your selections</div>${list(selected(),k=>`<div class="chip">${C[k][1]} ${button('remove:'+k,'×','remove').replace('<button',`<button aria-label="Remove ${C[k][1]}"`)}</div>`)||'<p>Select the outcomes that fit your needs.</p>'}<div id="krq-subtotal" role="status" aria-live="polite"></div></aside>`;
function result(){let q=quote;let ready=q.key,ref=q.ref||'',actions=q.paid?'<p>Payment confirmed. I’ll follow up by email about the next steps.</p>':(q.pay?button('pay','Accept & pay US$'+q.once.toLocaleString('en-US')+' ↗','cta'):(ready?q.callUrl:q.corp)?button('call','Book a corporate discovery call ↗','cta'):'')+(!ready?button('send',q.once||q.month?(q.pay?'Email my quote':'Email my estimate'):'Email my brief','outline')+button('ask','Contact us',q.corp||q.pay?'outline':'cta'):`<a class="outline" href="mailto:'+esc(D.dataset.contact)+'?subject=${ref}">Email us</a>`);
if(ready){
    if(!q.canRespond&&!q.pay&&!q.paid)actions='<a href="mailto:'+esc(D.dataset.contact)+'">Email us</a>';
    if(q.official&&q.canRespond)actions=button('accept','Accept quotation','cta')+actions;
    if(D.dataset.pdf==='1')actions+=button('pdf','Download PDF','outline');
    if(q.editable)actions+=button('edit','Create a new estimate','outline');
    if(q.canRespond)actions+=button('change','Request changes','outline')+button('decline','Decline','outline');
    if(q.reminders)actions+=button('stop','Stop reminders','outline');
}else actions+=button('details','Edit answers','outline')+button('print','Print or save PDF','outline');
return `<div class="tag">${ref||'Prepared for you'}</div><div class="krq-recipient">${q.client?'Prepared for '+esc(q.client)+' · Revision '+q.revision:''}</div><h1>${q.paid?'Payment received':esc(q.title)}</h1><p class="lead">${esc(q.a.Goal)}</p>${list(q.lines,([t,d,p,m])=>`<article><div class="krrow"><strong>${esc(t)}</strong><b>${price(p,m)}</b></div><p>${esc(d)}</p></article>`)}<div class="total">${q.once?`<div class="krrow">${q.pay?'Total':(q.official||q.paid?'One-time total':'Estimated one-time subtotal')}<b>${price(q.once)}</b></div>`:''}${q.month?`<div class="krrow">Monthly estimate<b>${price(q.month,true)}</b></div>`:''}${q.once||q.month?`<p>All payments are in USD. ${U.value==='USD'?'':q.fx?.time?`Indicative conversion · ${new Date(q.fx.time*1000).toLocaleDateString()} · <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">ExchangeRate-API</a> · US$${q.once||0} once${q.month?' + US$'+q.month+'/month':''}`:'Local rates unavailable. Showing USD.'}</p>`:''}</div>${list(q.notes,n=>`<p>${esc(n)}</p>`)}<details><summary>Review your answers</summary>${list(Object.entries(q.a),([k,v])=>`<p><strong>${esc(k)}</strong> · ${esc(v)}</p>`)}</details>${ready?`<p>Private link expires ${new Date(q.expires*1000).toLocaleDateString()}. ${q.sent===true?'Your copy has been queued for delivery.':q.sent===false?'Email delivery failed. Save this page link.':''}</p>`:''}<div class="actions">${actions}</div>`}
function guide(){
    const rules=[[/site|website|web page/i,'site'],[/shop|store|ecommerce|products/i,'store'],[/appointment|bookings?/i,'booking'],[/payments?|checkout/i,'checkout'],[/local|google|rank|seo/i,'seo'],[/chatgpt|ai search|ai visibility/i,'ai'],[/audience|customers|research/i,'audience'],[/train|staff|team/i,'train'],[/automat|workflow/i,'flow'],[/tool|calculator|assistant/i,'tool'],[/analytic|dashboard/i,'dash'],[/social|competitor/i,'social'],[/strategy|coaching/i,'one'],[/speaker|keynote/i,'speak']];
    const ids=rules.filter(([re])=>re.test(answers.Goal||'')).map(([,id])=>id);
    paths[7][2]=(ids.length?ids:['one','systems','consult']).join(' ');
}
function render(scroll=true){notice('');let h='',side='',title='';
if(params.has('topics')){D.innerHTML=`<div class="guide"><div class="tag">Workshop guide</div><h1>${params.get('topics')==='team'?'Team training':'Public workshops'}</h1><p>Return to your quote tab and choose a topic, or we can shape one together.</p>${list(topics(params.get('topics')==='team'),v=>{let [t,d]=v.split('|');return `<article><strong>${t}</strong><p>${d}</p></article>`})}</div>`;return}
if(stage===0){D.innerHTML=`<section class="opening"><div class="cover"><div class="tag">Service concierge &nbsp; / &nbsp; 01 of 05</div><div><h1>Get a <br>custom <br>quote.</h1><p>Choose a goal, compare services and see what your project could cost.</p></div><p class="foot">See pricing before sharing your email. Private training is quoted after we discuss your brief.</p></div><div class="routes"><h2>What can I help you with?</h2>${list(paths,([t,d],i)=>button('route:'+i,`<span class="knum">0${i+1}</span><div><strong>${t}</strong><p>${d}</p></div><span class="go" aria-hidden="true">→</span>`,'path'))}${items.length?button('reset','Start over'):''}</div></section>`;if(scroll){const h=D.querySelector('h1');if(h){h.tabIndex=-1;h.focus({preventScroll:true})}D.scrollIntoView({block:'start'})};return}
if(stage===1){title=paths[route][0];h=(+route===7?field('Goal','What is getting in the way?','For example, customers call because they cannot book online')+button('suggest','Find matching services','outline')+'<p>Matches use the words in your description. You choose what to include.</p>':'')+`<p class="lead">Select a service to see your estimate. You can combine services or change your choices.</p>${list(paths[route][2].split(' '),card)}${pickGroup()?`<h2>What should your site do?</h2><p>${has('extra')?'Choose at least one feature for your existing website.':'Choose the features you need. Your summary shows which ones are included and which add to your estimate.'}</p>${list(extras,card)}`:''}<div class="actions">${next()}${button('more','+ Add another service','outline')}</div>`;side=summary()}
if(stage===2){title='Tell me a little more.';h=details()+`<div class="actions">${next(has('train')&&selected().length===1?'Review brief':'See my quote')}</div>`;side=summary()}
if(stage===3)h=result();
if(stage===4){title=intent==='call'?'Let’s find a time.':intent==='ask'?'Get in touch.':intent==='pay'?'Confirm your contact details.':'Where should I send it?';h=`<p>I’ll email you a private link valid for 14 days. ${intent==='call'?'Next, select a free 30-minute appointment for approval.':intent==='pay'?'You’ll continue to PayPal to pay in USD.':''}</p>`+field('Name','Your name','Full name')+field('Email','Email address','you@example.com')+field('Company','Company','Business or organisation',!quote.corp)+(intent==='ask'?field('Message','What would you like to ask me?','Your question'):'')+``+(D.dataset.crm==='1'?'<label class="krq-opt"><input name="crm" type="checkbox" value="1"> Save my contact and project details in our client records for this enquiry.</label>':'')+(intent==='send'&&D.dataset.reminders==='1'?'<label class="krq-opt"><input name="remind" type="checkbox" value="1"> Email me up to three reminders about this quote.</label>':'')+`<input hidden name="fax" tabindex="-1" autocomplete="off"><div class="actions">${next(({call:'Choose a time',ask:'Send my enquiry',send:'Send my copy',pay:'Continue to PayPal'})[intent])}</div>`}
D.innerHTML=`<div class="krrow krnav">${quote?.key?'<span>Service concierge</span>':button('back','← Back')}<small>0${(quote?.key?5:Math.min(5,stage+1))} / 05</small>${button('reset','Start over')}</div><progress value="${(quote?.key?5:Math.min(5,stage+1))}" max="5"></progress><div class="layout ${side?'':'single'}"><form>${title?`<h1>${title}</h1>`:''}${h}</form>${side}</div>`;conditional();estimate();if(scroll){const h=D.querySelector('h1');if(h){h.tabIndex=-1;h.focus({preventScroll:true})}D.scrollIntoView({block:'start'})}}


const journey=crypto.randomUUID();function measure(type,keys){let body=new URLSearchParams({action:'krq',op:type,items:keys,journey});fetch(D.dataset.api,{method:'POST',body,headers:{'X-KRQ':'1'},keepalive:true}).catch(()=>{})}
async function api(op){const body=new URLSearchParams({action:'krq',op,journey,items:selected().join(','),crm:answers.crm||'',remind:answers.remind||'',name:answers.Name||'',company:answers.Company||'',email:answers.Email||'',fax:answers.fax||'',intent,stamp:quote?.stamp||'',key:quote?.key||'',state:params.get('state')||'',order:params.get('token')||''});for(let [k,v] of Object.entries(answers))if(v&&!['Name','Company','Email','fax','crm','remind'].includes(k))body.set('answers['+k+']',v);let r=await fetch(D.dataset.api,{method:'POST',body,headers:{'X-KRQ':'1'},cache:'no-store'});let x=await r.json();if(!x.success)throw Error(x.data||'Unable to process your request.');return x.data}
async function wait(fn){if(busy)return;busy=true;D.inert=true;D.setAttribute('aria-busy','true');notice('');try{await fn()}catch(e){notice(e.message+' '+D.dataset.contact)}finally{busy=false;D.inert=false;D.removeAttribute('aria-busy')}}
function clean(){answers=Object.fromEntries(Object.entries(answers).filter(([k])=>['Goal','Company','Name','Email','Market','Website'].includes(k)));quote=null}
function remove(k){items=items.filter(v=>v!==k);if(['site','store','eco','extra'].includes(k))items=items.filter(v=>!extras.includes(v));clean()}
function pick(k){if(items.includes(k))return remove(k);for(let group of ['site store eco extra','work speak train'])if(group.split(' ').includes(k))items=items.filter(v=>!group.split(' ').includes(v));if(['intel','monthly'].includes(k))items=items.filter(v=>!['intel','monthly','social','ai','audience','search'].includes(v));if(has('monthly intel')&&['social','ai','audience','search'].includes(k))return notice('That research is already included.');items.push(k);if(k!=='extra')measure('select',k);clean()}
function valid(){if(!selected().length||has('extra')&&!extras.some(k=>items.includes(k))){notice('Please select at least one service or existing website feature.');return false}return true}
async function onward(){if(intent==='call'){if(quote.callUrl)location.assign(quote.callUrl);else notice('Contact us to discuss your enquiry.');return}if(intent==='pay'){try{sessionStorage.setItem('krqPay',quote.key)}catch{};let x=await api('pay');if(x.url)location.assign(x.url);else{quote=x;render()}}}
D.onclick=e=>{const el=e.target.closest('[data-go]');if(!el||busy)return;let [go,id]=el.dataset.go.split(':');if(go==='suggest'){if(!answers.Goal?.trim())return notice('Describe your goal first.');guide();render(false);return}
if(go==='pdf')return wait(async()=>{
 const res=await fetch(D.dataset.api,{method:'POST',headers:{'X-KRQ':'1'},body:new URLSearchParams({action:'krq',op:'pdf',key:quote.key}),cache:'no-store'});
 if(!res.headers.get('content-type')?.includes('application/pdf'))throw Error('PDF unavailable. Use Print and Save as PDF.');
 const link=document.createElement('a');link.href=URL.createObjectURL(await res.blob());link.download=quote.ref+'.pdf';link.click();setTimeout(()=>URL.revokeObjectURL(link.href),30000);
});
if(go==='print'){window.print();return}
if(go==='edit'){
 items=[...quote.selected];if(items.some(k=>extras.includes(k))&&!has('site store eco'))items.unshift('extra');
 answers={...quote.a};delete answers.Message;quote={};stage=1;route=has('site store eco extra')?1:Math.max(0,paths.findIndex(p=>p[2].split(' ').includes(items[0])));history.replaceState(null,'',location.pathname);render();return;
}
if(['accept','decline','change','stop'].includes(go)){
 if(!confirm(({accept:'Accept this quotation and its stated terms?',decline:'Decline this quotation?',change:'Ask our team to discuss changes to this quotation?',stop:'Stop reminders for this quotation?'})[go]))return;
 return wait(async()=>{await api(go);quote=await api('view');render();notice(go==='stop'?'Reminders stopped.':'Response recorded.');});
}
if(go==='details'){stage=2;render();return}if(go==='reset'){history.replaceState(null,'',location.pathname);location.reload();return}if(go==='pick'||go==='remove'){go==='pick'?pick(id):remove(id);if(stage===2){stage=1;render();return}let y=scrollY;render(false);window.scrollTo(0,y);D.querySelector('[data-go="pick:'+id+'"]')?.focus({preventScroll:true});return}
if(go==='route'){route=+id;measure('begin',id);stage=1}else if(go==='more'){if(!valid())return;stage=0}else if(go==='back'){stage--;if(stage===3)delete answers.Message}else{intent=go;if(quote.key)return wait(onward);stage=4}render()};
D.oninput=e=>{let k=e.target.name;answers[k]=e.target.type==='checkbox'?(e.target.checked?'1':''):e.target.value;if(e.target.tagName==='SELECT'){benchmarkFields();if(k==='Timeline'){delete answers['Launch date'];render(false);D.querySelector('[name=Timeline]')?.focus()}estimate()}if(k==='Topic approach'||k==='Format'){delete answers[k==='Format'?'Location':'Topic'];conditional()}};
D.onsubmit=e=>{e.preventDefault();if(!valid())return;delete answers.crm;delete answers.remind;for(let [k,v] of new FormData(e.target))answers[k]=v.trim();if(stage===1){stage=2;render();return}wait(async()=>{if(stage===2){let validFields=new Set([...new FormData(e.target).keys()]);for(let k of Object.keys(answers))if(!validFields.has(k)&&!['Name','Email','Company'].includes(k))delete answers[k];quote=await api('preview');stage=3;render()}else if(stage===4){quote=await api('save');history.replaceState(null,'','#quote='+quote.key);stage=3;render();if(intent==='ask')notice('Enquiry recorded. Your reference is '+quote.ref);await onward()}})};
U.onchange=()=>{if(stage===3)render(false);else estimate()};
let key=(window.krqEntry?.hash||location.hash).startsWith('#quote=')?(window.krqEntry?.hash||location.hash).slice(7):params.has('krpaid')||params.has('krcancel')?(()=>{try{return sessionStorage.getItem('krqPay')}catch{return null}})():null;
if(key||params.has('krpaid')){quote={key:key||''};D.innerHTML='<p>Retrieving your private quotation…</p>';wait(async()=>{D.innerHTML='<a href="/get-a-quote/">Start a new quote</a>';quote=await api(params.has('krpaid')?'capture':'view');stage=3;render();history.replaceState(null,'',location.pathname+'#quote='+quote.key)})}else{let k=params.get('service');if(k&&Object.hasOwn(C,k)){route=paths.findIndex(p=>p[2].split(' ').includes(k));if(route<0){route=1;pick('extra')}measure('begin',String(route));pick(k);stage=1}render(false);if(params.has('krpaid'))notice('Please contact our team to verify your payment before retrying.')}
})()

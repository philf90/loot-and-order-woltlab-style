'use strict';
// Prüft Teaser-Slideshow (Box „loSlideshow“) und Blog im Stil (ab 1.1.4), nur GET-Anfragen:
//   node scripts/testenv/check-slideshow-blog.cjs <baseUrl> <screenshotDir> [css]
// Ohne [css] gilt der installierte Stil; mit [css] (build/stage/individual.css) wird es im Browser eingespielt.
// Slideshow bei 12 Breiten: Bild 3 : 1, Text nicht auf dem Bild, nichts abgeschnitten, Knopf bei allen Slides gleich weit unter dem Text, Klickflächen >= 24 px, Bild führt
// zum Artikel, Auswahlbalken; reduzierte Bewegung ohne Bildwechsel. Braucht mindestens 3 Slides auf dem Dashboard.
// Ab Slideshow-Paket 0.2.0 (Skript auf der Seite; vorher mit LO_SCRIPT=<slideshow.js> einspielen): Höhe folgt dem Slide, bleibt
// stehen, solange die Slideshow aus dem Bild gescrollt ist, und wird bei reduzierter Bewegung nicht gesetzt.
// LO_STORAGE_STATE + LO_ENTRY=<Blog-Artikel-ID> + LO_ARTICLE=<Artikel-ID>: Artikelseiten auf Pergament.
// LO_EMPTY_LIST=<Pfad>: leere Kartenliste ohne Pergamentstreifen (z. B. /blog/ ohne öffentliche Blogs).
const { chromium } = require('playwright');
const fs = require('fs');
const [baseArg, S, cssFile] = process.argv.slice(2);
if (!baseArg || !S) { console.error('usage: check-slideshow-blog.cjs <baseUrl> <screenshotDir> [css]'); process.exit(2); }
const B = baseArg.replace(/\/$/, '');
const STATE = process.env.LO_STORAGE_STATE;
fs.mkdirSync(S, { recursive: true });
let fail=0,n=0,scripted=0;const ok=(c,m)=>{n++;if(!c){fail++;console.log('FAIL',m)}};
(async()=>{const b=await chromium.launch();
const ctx=(w,o={})=>b.newContext({viewport:{width:w,height:900},locale:'de-DE',...o});
const open=async(c,u)=>{const p=await c.newPage();p.on('pageerror',e=>ok(false,'pageerror '+e.message));await p.goto(B+u,{waitUntil:'networkidle'});if(cssFile){const id=await p.evaluate(()=>[...document.styleSheets].map(s=>(s.href||'').match(/style-(\d+)\.css/)).find(Boolean)?.[1]);await p.addStyleTag({content:fs.readFileSync(cssFile,'utf8').replace(/\.\.\/images\/style-0\//g,`${B}/images/style-${id}/`)})}if(process.env.LO_SCRIPT&&await p.$('.loSlideshow .slideshowPro'))await p.evaluate(src=>{const s=document.createElement('script');s.dataset.slideshow=document.querySelector('.loSlideshow .slideshowPro').id;s.textContent=src;document.body.append(s)},fs.readFileSync(process.env.LO_SCRIPT,'utf8'));await p.waitForTimeout(300);return p};
// Abstand zwischen der Unterkante des Slides und der Liste, natürliche Höhe des Slides, senkrechter Versatz
const fitOf=(p,i)=>p.evaluate(i=>{const u=document.querySelector('.loSlideshow .slideshowPro'),r=e=>e.getBoundingClientRect(),l=u.children[i],t=l.firstElementChild;return{h:r(u).height,off:Math.abs(r(l).left-r(u).left),d:r(u).height-(r(t).bottom-r(l).top),top:u.scrollTop,cut:r(l.querySelector('.slideshowMore')).bottom-r(u).bottom,text:Math.max(...[...t.children].map(e=>r(e).bottom))-r(t).bottom}},i);
const go=async(p,i)=>{await p.$eval(`.slideshowProItemIndicator > div:nth-child(${i+1}) a`,e=>e.click());await p.waitForTimeout(1100)};
await Promise.all([320,390,544,545,768,1024,1025,1280,1366,1440,1600,1920].map(async w=>{const c=await ctx(w);const p=await open(c,'/');
 const m=await p.evaluate(()=>{const r=e=>e.getBoundingClientRect();const box=document.querySelector('.loSlideshow .slideshowBox');const ul=box.querySelector('.slideshowPro');const u=r(ul);const lis=[...ul.children].map(li=>{const l=r(li),bg=r(li.querySelector('.slideshowBackgroundImage')),h=li.querySelector('header'),a=li.querySelector('.slideshowMore'),P=li.querySelector('p');return{shown:Math.abs(l.left-u.left)<2,ratio:bg.width/bg.height,bgBelow:r(h).top>=bg.bottom&&r(a).top>=bg.bottom,wide:Math.abs(l.width-u.width)<1,fit:r(a).bottom<=l.bottom+.5&&r(P).bottom<=l.bottom+.5&&h.scrollHeight<=h.clientHeight+1&&r(a).right<=l.right+.5,p:getComputedStyle(P).display,ah:r(a).height,gap:r(a).left>r(P).left+50?null:r(a).top-r(P).bottom}});
 const ind=[...box.querySelectorAll('.slideshowProItemIndicator a')].map(a=>[r(a).width,r(a).height]);const mm=document.querySelector('.mainMenu .boxMenu');
 // Klick mitten aufs Bild trifft den Link (gerade sichtbarer Slide, das Plugin schaltet von selbst weiter)
 const b0=r(ul.children[0].querySelector('.slideshowBackgroundImage'));scrollTo(0,b0.top+scrollY-200);const b1=r(ul.children[0].querySelector('.slideshowBackgroundImage'));const hit=document.elementFromPoint(r(ul).left+r(ul).width/2,b1.top+b1.height/2);
 return{lis,ind,scripted:!!ul.style.height,ov:document.documentElement.scrollWidth-innerWidth,h:u.height,hit:hit?.className,nav:mm&&mm.clientWidth?mm.scrollWidth-mm.clientWidth:0}});
 m.lis.forEach((l,i)=>{ok(Math.abs(l.ratio-3)<.03,w+' ratio '+l.ratio);ok(l.bgBelow,w+' text overlaps '+i);ok(l.wide,w+' width');ok(l.fit||(m.scripted&&!l.shown),w+' clipped '+i);ok(l.p!='none',w+' p hidden');ok(l.ah>=24,w+' button h')});
 {const g=m.lis.map(l=>l.gap).filter(x=>x!==null);ok(!g.length||Math.max(...g)-Math.min(...g)<1,w+' button gap '+g.map(Math.round))}
 m.ind.forEach(([x,y])=>ok(x>=24&&y>=24,w+' indicator '+x+'x'+y));ok(m.ov<=0,w+' overflow '+m.ov);ok(m.hit=='slideshowMore',w+' hit '+m.hit);
 console.log(w,'Höhe',m.h|0,'Nav fehlt',m.nav);
 // Balken 3 anklicken
 await p.click('.slideshowProItemIndicator > div:nth-child(3) a');await p.waitForTimeout(1200);const s=await p.evaluate(()=>{const u=document.querySelector('.slideshowPro');return Math.abs(u.children[2].getBoundingClientRect().left-u.getBoundingClientRect().left)});ok(s<2,w+' slide 3 offset '+s);
 if(await p.evaluate(()=>!!document.querySelector('.loSlideshow .slideshowPro').style.height)){
  scripted++;await p.evaluate(()=>scrollTo(0,document.querySelector('.loSlideshow').getBoundingClientRect().top+scrollY-120));await p.waitForTimeout(200);
  const hs=[];for(const i of [0,1,2,3,4].filter(i=>i<m.lis.length)){await go(p,i);const f=await fitOf(p,i);hs.push(Math.round(f.h));ok(f.off<2&&Math.abs(f.d)<1&&f.cut<=0&&f.text<1&&f.top==0,`${w} height follows slide ${i} ${JSON.stringify(f)}`)}
  console.log(w,'Höhe je Slide',hs.join(' '));
  // aus dem Bild gescrollt: Höhe steht still; zurück: passt wieder
  const lo=hs.indexOf(Math.min(...hs)),hi=hs.indexOf(Math.max(...hs));
  if(hs[hi]-hs[lo]>2){await go(p,hi);await p.evaluate(()=>scrollTo({top:document.querySelector('.loSlideshow').getBoundingClientRect().bottom+scrollY+50,behavior:'instant'}));await p.waitForTimeout(200);await go(p,lo);ok(Math.abs((await fitOf(p,lo)).h-hs[hi])<1,w+' height moves while out of view');
   await p.evaluate(()=>scrollTo({top:document.querySelector('.loSlideshow').getBoundingClientRect().top+scrollY-120,behavior:'instant'}));await p.waitForTimeout(1000);const i=await p.evaluate(()=>[...document.querySelectorAll('.loSlideshow .slideshowProItemIndicator > div')].findIndex(e=>e.classList.contains('active')));ok(Math.abs((await fitOf(p,i)).d)<1,w+' height after return')}
  // Tastatur: Knopf im höchsten Slide, Liste darf nicht senkrecht verrutschen
  await go(p,lo);await p.$eval('.loSlideshow .slideshowPro',(u,i)=>u.children[i].querySelector('.slideshowMore').focus(),hi);await p.waitForTimeout(1000);const k=await fitOf(p,hi);ok(k.off<2&&k.top==0&&k.cut<=0,w+' focus '+JSON.stringify(k));
  // andere Breite
  await go(p,0);await p.setViewportSize({width:w==390?844:Math.max(320,w-60),height:900});await p.waitForTimeout(500);{const i=await p.evaluate(()=>[...document.querySelectorAll('.loSlideshow .slideshowProItemIndicator > div')].findIndex(e=>e.classList.contains('active')));const f=await fitOf(p,i);ok(Math.abs(f.d)<1&&f.off<2,w+' after resize '+JSON.stringify(f))}
  await p.setViewportSize({width:w,height:900});await p.evaluate(()=>scrollTo(0,0));await go(p,2)}
 if([390,768,1440].includes(w)){await (await p.$('.loSlideshow')).screenshot({path:`${S}/sl_${w}.png`})}
 await c.close()}));
{const c=await ctx(1440,{reducedMotion:'reduce'});const p=await open(c,'/');const x=()=>p.$eval('.slideshowPro',e=>e.scrollLeft);await p.waitForTimeout(6000);ok(await x()==0,'reduced motion moves');ok(await p.$eval('.slideshowPro',e=>!e.style.height),'reduced motion: fixed height');ok(await p.$eval('.slideshowPro',e=>[...e.children].every(l=>l.getBoundingClientRect().right<=e.getBoundingClientRect().right+1)),'reduced motion: all visible');await (await p.$('.loSlideshow')).screenshot({path:`${S}/sl_rm.png`})}
if(STATE)for(const w of [390,1440]){const c=await ctx(w,{storageState:STATE});for(const [k,u] of [['entry',process.env.LO_ENTRY&&`/blog/index.php?entry/${process.env.LO_ENTRY}-x/`],['article',process.env.LO_ARTICLE&&`/index.php?article/${process.env.LO_ARTICLE}/`]].filter((e)=>e[1])){const p=await open(c,u);const m=await p.evaluate(()=>{const s=document.querySelector('.section.entry');const t=[...s.querySelectorAll('.entry__content p')].find(x=>x.textContent.trim());return{bg:getComputedStyle(s).backgroundColor,col:getComputedStyle(t).color,ov:document.documentElement.scrollWidth-innerWidth,u:getComputedStyle(s.querySelector('.entry__content p a')||t).textDecorationLine}});console.log(k,w,JSON.stringify(m));ok(m.bg=='rgb(222, 190, 144)',k+' bg');ok(m.col=='rgb(30, 14, 10)',k+' ink');ok(m.ov<=0,k+' ov');if(k=='entry')await p.screenshot({path:`${S}/entry_${w}.png`,fullPage:true})}
 }
if(process.env.LO_EMPTY_LIST){const c=await ctx(1440);const p=await open(c,process.env.LO_EMPTY_LIST);ok(await p.$eval('.listView__itemContainer',e=>getComputedStyle(e).display)=='none','empty strip');await p.screenshot({path:`${S}/empty.png`});}
ok(!process.env.LO_SCRIPT||scripted==12,'script active at '+scripted+' of 12');console.log('Höhe je Slide bei',scripted,'von 12 Breiten');
console.log(n,'Prüfungen,',fail,'Fehler');await b.close();process.exit(fail?1:0)})().catch(e=>{console.error(e.message);process.exit(1)});

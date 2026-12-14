{
const $=s=>document.querySelector(s);
const slug=s=>s.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
const RC={T:'#6ea8ff',H:'#5fd08a',M:'#ff7a5c',R:'#ffb35c',P:'#f5c463'};
const RL={T:'T',H:'H',M:'N',R:'F',P:'!'};
const fmt=t=>{t=Math.round(t);return Math.floor(t/60)+':'+String(t%60).padStart(2,'0')};

/* ---------- Aufstellungskarten (eigene schematische SVG) ---------- */
function room(s){
 const st='fill="#2a2522" stroke="#6e665f" stroke-width="2"';
 if(s==='circle')return `<ellipse cx="200" cy="130" rx="186" ry="122" ${st}/>`;
 if(s==='rect')return `<rect x="12" y="12" width="376" height="236" rx="18" ${st}/>`;
 if(s==='lake')return `<rect x="10" y="10" width="380" height="240" rx="26" fill="#14303a" stroke="#3c6a78" stroke-width="2"/>`;
 if(s==='plateau')return `<path d="M30 60 L90 18 L300 14 L378 70 L386 190 L320 246 L90 244 L18 180 Z" ${st}/><path d="M30 60 L90 18 L300 14 L378 70 L386 190 L320 246 L90 244 L18 180 Z" fill="none" stroke="#c51b14" stroke-width="3" stroke-dasharray="2 7"/>`;
 if(s==='lair')return `<path d="M200 12 C330 12 392 80 392 140 C392 200 320 236 240 240 L232 258 L168 258 L160 240 C80 236 8 200 8 140 C8 80 70 12 200 12 Z" ${st}/>`;
 return `<path d="M24 40 C60 8 170 14 230 10 C320 6 384 30 388 90 C394 160 380 230 300 246 C210 258 110 252 50 236 C10 222 8 140 14 96 C16 70 16 52 24 40 Z" ${st}/>`;
}
function token(e){const c=RC[e.k];return `<g><circle cx="${e.x}" cy="${e.y}" r="8.5" fill="${c}" stroke="#100e0d" stroke-width="1.5"/>${e.off?`<circle cx="${e.x}" cy="${e.y}" r="12" fill="none" stroke="${c}" stroke-dasharray="3 2"/>`:''}<text x="${e.x}" y="${e.y+3.6}" text-anchor="middle" class="tk">${RL[e.k]}</text></g>`}
function wedge(x,y,dir,ang,r){const a1=(dir-ang/2)*Math.PI/180,a2=(dir+ang/2)*Math.PI/180;return `M${x} ${y} L${(x+r*Math.cos(a1)).toFixed(1)} ${(y+r*Math.sin(a1)).toFixed(1)} A${r} ${r} 0 0 1 ${(x+r*Math.cos(a2)).toFixed(1)} ${(y+r*Math.sin(a2)).toFixed(1)} Z`}
function el(e){
 switch(e.k){
 case 'room':return room(e.s);
 case 'z':{const c=e.t==='bad'?'#e0483c':e.t==='ok'?'#5fd08a':'#e9a52b';return `<circle cx="${e.x}" cy="${e.y}" r="${e.r}" fill="${e.t==='bad'?'rgba(224,72,60,.14)':'none'}" stroke="${c}" stroke-width="1.5" stroke-dasharray="6 4"/>${e.l?`<text x="${e.x}" y="${Math.max(13,e.y-e.r-4)}" text-anchor="middle" class="zl" fill="${c}">${e.l}</text>`:''}`}
 case 'b':{const lp=e.lb==='b'?[e.x,e.y+31,'middle']:e.lb==='r'?[e.x+20,e.y+4,'start']:[e.x,e.y-21,'middle'];return `<circle cx="${e.x}" cy="${e.y}" r="15" fill="#7a110d" stroke="#f5c463" stroke-width="2.5"/><text x="${lp[0]}" y="${lp[1]}" text-anchor="${lp[2]}" class="bl">${e.l}</text>`}
 case 'a':return `<circle cx="${e.x}" cy="${e.y}" r="9" fill="#6b4a9a" stroke="#d9c6ff" stroke-width="1.5"/><text x="${e.x}" y="${e.y-14}" text-anchor="middle" class="al">${e.l}</text>`;
 case 'T':case 'H':case 'M':case 'R':case 'P':return token(e);
 case 'ar':{const p=e.p.map(q=>q.join(' ')).join(' L');const l=e.p[e.p.length-1];return `<path d="M${p}" fill="none" stroke="#f5c463" stroke-width="2" marker-end="url(#ah)"/>${e.l?`<text x="${l[0]}" y="${l[1]-10}" text-anchor="end" class="tx">${e.l}</text>`:''}`}
 case 'tx':return `<text x="${e.x}" y="${e.y}" text-anchor="middle" class="tx">${e.l}</text>`;
 case 'span':return `<path d="M${e.x1} ${e.y1-12} L${e.x2} ${e.y2-12}" stroke="#e6ded2" stroke-width="1" marker-start="url(#tick)" marker-end="url(#tick)"/><text x="${(e.x1+e.x2)/2}" y="${(e.y1+e.y2)/2-17}" text-anchor="middle" class="tx">${e.l}</text>`;
 case 'cone':return `<path d="${wedge(e.x,e.y,e.dir,e.ang,e.r)}" fill="${e.t==='tail'?'rgba(233,165,43,.16)':'rgba(224,72,60,.22)'}" stroke="${e.t==='tail'?'#e9a52b':'#e0483c'}" stroke-width="1"/>`;
 case 'snow':return `<g fill="rgba(220,236,255,.55)"><ellipse cx="${e.x}" cy="${e.y}" rx="30" ry="14"/><ellipse cx="${e.x+34}" cy="${e.y+8}" rx="18" ry="9"/><ellipse cx="${e.x-26}" cy="${e.y-14}" rx="16" ry="8"/></g>`;
 case 'web':return `<ellipse cx="200" cy="130" rx="170" ry="108" fill="none" stroke="rgba(230,222,210,.35)" stroke-width="26" stroke-dasharray="2 5"/>`;
 case 'ring':return `<circle cx="${e.x}" cy="${e.y}" r="${e.r}" fill="none" stroke="#f5c463" stroke-width="1.5" stroke-dasharray="5 4"/>`;
 case 'well':return `<circle cx="${e.x}" cy="${e.y}" r="34" fill="#1d4a5a" stroke="#4fa3bd" stroke-width="2"/><circle cx="${e.x}" cy="${e.y}" r="24" fill="none" stroke="#3b8aa3" stroke-dasharray="3 3"/>`;
 case 'pud':return `<ellipse cx="${e.x}" cy="${e.y}" rx="11" ry="7" fill="#4fbf4a" opacity=".8"/>`;
 case 'tot':return `<rect x="${e.x-5}" y="${e.y-12}" width="10" height="20" rx="2" fill="#c28a3a" stroke="#100e0d"/><text x="${e.x}" y="${e.y+20}" text-anchor="middle" class="al">${e.l}</text>`;
 case 'cry':return `<polygon points="${e.x},${e.y-22} ${e.x+12},${e.y-4} ${e.x+6},${e.y+14} ${e.x-8},${e.y+14} ${e.x-13},${e.y-4}" fill="#9b5fd6" stroke="#e2c8ff" stroke-width="1.5"/><circle cx="${e.x}" cy="${e.y}" r="30" fill="rgba(155,95,214,.15)" stroke="#9b5fd6" stroke-dasharray="4 3"/>`;
 case 'fung':return `<g fill="#8d6b2e" opacity=".85"><circle cx="${e.x}" cy="${e.y}" r="14"/><circle cx="${e.x+14}" cy="${e.y+6}" r="9"/><circle cx="${e.x-12}" cy="${e.y+8}" r="8"/></g>`;
 case 'mist':return `<ellipse cx="200" cy="130" rx="200" ry="130" fill="url(#mist)"/>`;
 case 'plat':return `<rect x="112" y="50" width="176" height="160" rx="22" fill="#2a2522" stroke="#6e665f" stroke-width="2"/>`;
 case 'ped':return `<circle cx="${e.x}" cy="${e.y}" r="9" fill="#3a3533" stroke="#b9b2a8"/><circle cx="${e.x}" cy="${e.y}" r="4" fill="#e6f3ff"/>`;
 case 'soul':return `<path d="M${e.x-8} ${e.y+10} Q${e.x-9} ${e.y-10} ${e.x} ${e.y-10} Q${e.x+9} ${e.y-10} ${e.x+8} ${e.y+10} L${e.x+4} ${e.y+6} L${e.x} ${e.y+10} L${e.x-4} ${e.y+6} Z" fill="#bfe6ff" opacity=".85"/>`;
 case 'trap':return `<g stroke="#bfe6ff" stroke-width="2"><path d="M${e.x-9} ${e.y} L${e.x+9} ${e.y} M${e.x} ${e.y-9} L${e.x} ${e.y+9} M${e.x-6} ${e.y-6} L${e.x+6} ${e.y+6} M${e.x+6} ${e.y-6} L${e.x-6} ${e.y+6}"/></g>`;
 case 'ramp':return `<rect x="170" y="30" width="44" height="200" rx="6" fill="#3a3533" opacity=".7"/><text x="192" y="246" text-anchor="middle" class="tx">Rampe</text>`;
 case 'axes':return `<g stroke="#e0483c" stroke-width="1.5" stroke-dasharray="7 6" opacity=".75"><path d="M20 140 L380 140"/><path d="M200 16 L200 236"/><path d="M70 40 L330 236"/><path d="M330 40 L70 236"/></g>`;
 case 'cave':return `<path d="M${e.x} ${e.y-30} Q${e.x+(e.x<200?30:-30)} ${e.y} ${e.x} ${e.y+30}" fill="#14110f" stroke="#6e665f" stroke-width="2"/><g fill="#e0483c">${[0,1,2].map(i=>`<circle cx="${e.x+(e.x<200?14:-14)}" cy="${e.y-14+i*14}" r="3.5"/>`).join('')}</g><text x="${e.x+(e.x<200?36:-36)}" y="${e.y+44}" text-anchor="middle" class="tx">${e.l}</text>`;
 }
 return '';
}
function mapSVG(m,id){
 const roles=new Set(m.el.map(e=>e.k).filter(k=>RC[k]));
 const leg={T:'Tank (gestrichelt: Off-Tank)',H:'Heiler',M:'Nahkampf',R:'Fernkampf',P:'markierter / verfolgter Spieler'};
 return `<figure class="map"><svg viewBox="0 0 400 260" role="img" aria-label="${m.cap.replace(/"/g,'')}"><defs><marker id="ah" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 0 L10 5 L0 10 Z" fill="#f5c463"/></marker><marker id="tick" viewBox="0 0 4 10" refX="2" refY="5" markerWidth="4" markerHeight="10"><path d="M2 0 L2 10" stroke="#e6ded2"/></marker><radialGradient id="mist"><stop offset="35%" stop-color="rgba(200,210,215,0)"/><stop offset="100%" stop-color="rgba(200,210,215,.55)"/></radialGradient></defs>${(()=>{const s=m.el.map(el).join('');const t=[];const g=s.replace(/<text(?![^>]*class="tk")[^>]*>[^<]*<\/text>/g,x=>{t.push(x);return ''});return g+'<g class="lbl">'+t.join('')+'</g>'})()}</svg>
 <figcaption>${m.cap}</figcaption><ul class="leg">${[...roles].map(k=>`<li><i style="background:${RC[k]}">${RL[k]}</i>${leg[k]}</li>`).join('')}<li><i class="lb"></i>Boss</li></ul></figure>`;
}

/* ---------- Übersichtsgrafiken je Raid ---------- */
function node(x,y,l,o={}){const w=o.w||118;return `<g class="nd${o.lock?' lock':''}${o.cls?' '+o.cls:''}"><rect x="${x-w/2}" y="${y-15}" width="${w}" height="30" rx="6"/><text x="${x}" y="${y+4.5}" text-anchor="middle">${l}</text></g>`}
function ln(p,dash){return `<path d="M${p.map(q=>q.join(' ')).join(' L')}" class="ln${dash?' dash':''}" marker-end="url(#hah)"/>`}
const HD='<defs><marker id="hah" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto"><path d="M0 0 L10 5 L0 10 Z" fill="#e9a52b"/></marker></defs>';
const HERO={
 bd:()=>`<svg viewBox="0 0 560 360" role="img" aria-label="Aufbau Tiefengrabhügel: drei Eingänge führen zu fünf frei wählbaren Bossen; deren Splitter öffnen die Tür zu den letzten drei Bossen.">${HD}
  <text x="70" y="26" class="hh" text-anchor="middle">Eingänge</text><text x="280" y="26" class="hh" text-anchor="middle">Frei wählbar</text><text x="480" y="26" class="hh" text-anchor="middle">Vord'anaar</text>
  ${node(70,80,'Winterquell',{cls:'ent'})}${node(70,180,'Hyjal',{cls:'ent'})}${node(70,280,'Schwarzschlund',{cls:'ent'})}
  <path d="M214 64 L208 64 L208 304 L214 304" class="br"/>${ln([[129,80],[216,64]])}${ln([[129,180],[216,244]])}${ln([[129,280],[204,280]],1)}
  ${node(280,64,'Chillhowl')}${node(280,124,'Tangleclaw')}${node(280,184,'Khalith')}${node(280,224+20,'Well of Sorrow')}${node(280,304,'Amethrax')}
  <path d="M342 64 C380 64 380 304 342 304" class="br"/>
  ${ln([[376,184],[396,184]])}<g class="door"><rect x="398" y="160" width="36" height="48" rx="18"/><text x="416" y="226" text-anchor="middle">Tür</text></g>
  <text x="372" y="340" class="hs" text-anchor="middle">5 Splitter → Edelstein → Quest → Brosche</text>
  ${node(502,96,"Del'lynar",{lock:1,w:96})}${node(502,184,'Ravus &amp; D.',{lock:1,w:96})}${node(502,272,'Sonya',{lock:1,w:96})}
  ${ln([[434,172],[474,114]],1)}${ln([[434,184],[451,184]],1)}${ln([[434,196],[474,254]],1)}</svg>`,
 hy:()=>{const W=[['Undergrove','Gloomlurker','Gharalis','Kathris'],['Verdant Lab.','Ancient','Battalion','Sylvestris'],['Südflügel','Anara','Minderel','Stillwind']];
  return `<svg viewBox="0 0 560 380" role="img" aria-label="Aufbau Hyjalgipfel: Bandalar öffnet drei Flügel mit je drei Bossen in beliebiger Reihenfolge; danach folgen im Rootspire Council, Nythus und The Wild King.">${HD}
  ${node(280,32,'Bandalar',{w:140})}
  ${W.map((w,i)=>{const x=95+i*185;return `${ln([[280,47],[x,86]])}<text x="${x}" y="100" text-anchor="middle" class="hh">${w[0]}</text>${node(x,128,w[1])}${node(x,172,w[2])}${node(x,216,w[3])}${ln([[x,143],[x,157]])}${ln([[x,187],[x,201]])}${ln([[x,231],[280,282]])}`}).join('')}
  ${node(110,320,'Council of Thorns',{w:150,cls:'fin'})}${node(280,320,'Nythus',{cls:'fin'})}${node(450,320,'The Wild King',{w:140,cls:'fin'})}
  ${ln([[185,320],[221,320]])}${ln([[339,320],[380,320]])}<text x="280" y="355" class="hh" text-anchor="middle">Rootspire</text><text x="280" y="373" class="hs" text-anchor="middle">nach allen drei Flügeln: Weg unter Bandalars Kreis</text></svg>`},
 ony:()=>{const S=[['Kargath',34,300],['Schwarzfels',102,250],['Orgrimmar',60,180],['Desolace',128,120],['Pestländer',212,150],['Emberstrife',255,230],['4 Drachen',332,280],['Drakkisath',357,180],['Rexxar',315,100]];
  const P=[['p1','P1 · 100–65 % Boden'],['p2','P2 · 65–40 % Luft'],['p3','P3 · 40–0 % Boden']];
  return `<svg viewBox="0 0 560 360" role="img" aria-label="Einstimmung Horde als Weg von Kargath über Schwarzfels, Orgrimmar, Desolace, Pestländer, Emberstrife, vier Drachen und Drakkisath zu Rexxar; danach Onyxias Hort mit drei Phasen.">${HD}
  <path d="M${S.map(s=>s[1]+' '+s[2]).join(' L')}" class="trail"/>
  ${S.map((s,i)=>`<circle cx="${s[1]}" cy="${s[2]}" r="7" class="stop"/><text x="${s[1]}" y="${s[2]+(i%2?-14:22)}" text-anchor="middle" class="sl">${s[0]}</text>`).join('')}
  ${ln([[323,98],[416,100]])}<text x="180" y="30" class="hh" text-anchor="middle">Einstimmung (Horde)</text><text x="470" y="30" class="hh" text-anchor="middle">Onyxias Hort</text>
  <g transform="translate(470 100)"><circle r="48" class="ring1"/><path d="M0 -48 A48 48 0 0 1 42.3 22.6 L0 0Z" class="p1"/><path d="M42.3 22.6 A48 48 0 0 1 -9.4 47.1 L0 0Z" class="p2"/><path d="M-9.4 47.1 A48 48 0 0 1 0 -48 L0 0Z" class="p3"/><circle r="24" fill="#100e0d"/></g>
  ${P.map((p,i)=>`<rect x="404" y="${170+i*22}" width="11" height="11" rx="2" class="${p[0]}"/><text x="422" y="${180+i*22}" class="hs">${p[1]}</text>`).join('')}
  <text x="470" y="262" class="hs" text-anchor="middle">Drakefire-Amulett:</text><text x="470" y="278" class="hs" text-anchor="middle">tragen, nicht anlegen</text></svg>`}
};

/* ---------- Bausteine ---------- */
const evText={gut:['gut belegt','mehrere unabhängige Guides'],zwei:['zwei Hauptquellen','WT und CC'],eine:['eine Hauptquelle','nur CC mit voller Taktik'],offen:['nicht verifiziert','nur Spieldaten, kein Kill']};
function comp(c){if(!c)return '';return `<span class="cp"><i class="ct">${c[0]}</i><i class="ch">${c[1]}</i><i class="cd">${c[2]}</i></span>`}
function phases(b){if(!b.ph)return '';
 return `<div class="ph" role="img" aria-label="Phasenverlauf ${b.name}">${b.ph.map((p,i)=>`<div class="seg s${i%3}" style="flex:${p[0]-p[1]}"><span class="pct">${p[4]!==undefined?p[4]:p[0]+' %'}</span><b>${p[2]}</b><small>${p[3]}</small></div>`).join('')}</div>${b.phNote?`<p class="note">${b.phNote}</p>`:''}`}
function timeline(b){const t=b.tl;if(!t)return '';const L=t.len,step=L>120?30:L>70?15:10;let ticks='';for(let s=0;s<=L;s+=step)ticks+=`<span style="left:${s/L*100}%">${fmt(s)}</span>`;
 return `<div class="tl"><div class="tlh"><h4>Zeitleiste</h4><small>Quelle: ${t.src}. Ungefähre Werte.</small></div>${t.rows.map(r=>`<div class="tr"><div class="tn">${r.l}${r.note?`<small>${r.note}</small>`:''}</div><div class="tt c-${r.c}">${(r.bars||[]).map(x=>`<i class="bar" style="left:${x[0]/L*100}%;width:${x[1]/L*100}%" title="${fmt(x[0])}–${fmt(x[0]+x[1])}"></i>`).join('')}${(r.m||[]).map(x=>`<i class="mk" style="left:${x/L*100}%" title="${fmt(x)}"></i>`).join('')}${t.enrage?`<i class="en" style="left:100%"></i>`:''}</div></div>`).join('')}<div class="tr ax"><div class="tn"></div><div class="tx2">${ticks}</div></div>${t.enrage?`<p class="note"><b class="red">Rote Linie:</b> Enrage nach ${fmt(t.enrage)}.</p>`:''}</div>`}
function abil(b){return `<table class="stack ab"><thead><tr><th>Fähigkeit</th><th>Wirkung</th><th>Werte</th><th>Reaktion</th></tr></thead><tbody>${b.ab.map(a=>a.length===1?`<tr class="grp"><td colspan="4">${a[0].slice(1)}</td></tr>`:`<tr><td><b>${a[0]}</b></td><td>${a[1]}</td><td>${a[2]}</td><td>${a[3]}</td></tr>`).join('')}</tbody></table>`}
function roles(b){if(!b.roles)return `<div class="nor"><b>Rollen-Kurzfassung folgt nach den ersten Kills.</b> Für diesen Boss gibt es noch keine erprobte Taktik. Aus den Fähigkeitsnamen allein wären die Hinweise geraten, deshalb bleiben sie bewusst weg.</div>`;
 const R=[['t','Tank','rt'],['h','Heiler','rh'],['d','Schaden','rd']];
 return `<div class="roles">${R.map(r=>`<div class="role ${r[2]}"><h4>${r[1]}</h4><ul>${b.roles[r[0]].map(x=>`<li>${x}</li>`).join('')}</ul></div>`).join('')}</div>`}
function boss(r,b,i){const id=r.id+'-'+b.id;const ev=evText[b.ev];
 return `<section class="boss${b.locked?' locked':''}" id="${id}"><header class="bh"><div><span class="nr">Boss ${i+1}${b.locked?' · hinter der Tür':''}</span><h2>${b.name}</h2><p class="sub">${b.sub}</p></div>
 <dl class="meta">${b.meta.diff!=='–'?`<div><dt>Schwierigkeit</dt><dd>${b.meta.diff} <small>(Method)</small></dd></div>`:''}${b.meta.dur!=='–'?`<div><dt>Dauer</dt><dd>${b.meta.dur}</dd></div>`:''}${b.meta.comp?`<div><dt>Tank · Heiler · Schaden</dt><dd>${comp(b.meta.comp)}</dd></div>`:''}<div><dt>Enrage</dt><dd>${b.meta.enr}</dd></div><div><dt>Quellenlage</dt><dd><span class="ev ev-${b.ev}" title="${ev[1]}">${ev[0]}</span></dd></div></dl></header>
 <p class="intro">${b.intro}</p>
 ${b.flow||b.map?`<div class="fm">${b.flow?`<div class="flow"><h3>Ablauf</h3><ol>${b.flow.map(f=>`<li><span class="when">${f[0]}</span><span>${f[1]}</span></li>`).join('')}</ol></div>`:''}${b.map?mapSVG(b.map,id):''}</div>`:''}
 ${phases(b)}${timeline(b)}
 ${b.prio?`<div class="prio"><h4>${b.prio.t}</h4><table><tbody>${b.prio.rows.map(p=>`<tr><td>${p[0]}</td><td><b>${p[1]}</b></td></tr>`).join('')}</tbody></table><p>${b.prio.rec}</p></div>`:''}
 <h3>Fähigkeiten</h3>${b.locked?'<p class="warn">Nur aus den Spieldateien gelesen (Talents Forever), im Kampf noch nicht gesehen. Kann sich ändern.</p>':''}${abil(b)}
 <h3>Kurz für deine Rolle</h3>${roles(b)}
 ${b.diff?`<details class="diff" open><summary>Abweichungen zwischen den Quellen</summary><ul>${b.diff.map(d=>`<li>${d}</li>`).join('')}</ul></details>`:''}
 <p class="srcl">Quellen: ${b.src.map(s=>`<a href="#${r.id}-q-${slug(s)}">${s}</a>`).join(' ')}</p></section>`}
function raid(r){
 return `<article class="raid" id="${r.id}" hidden>
 <section class="hero"><div class="ht"><p class="kick">WoW Forever · Raid-Guide</p><h1>${r.name}</h1><p class="en">${r.en}</p><p class="lead">${r.lead}</p>
 <dl class="facts">${r.facts.map(f=>`<div><dd>${f[0]}</dd><dt>${f[1]}</dt></div>`).join('')}</dl></div><figure class="hv">${HERO[r.hero]()}</figure></section>
 <p class="status"><b>Quellenlage:</b> ${r.status}</p>
 <nav class="toc scroll" aria-label="Abschnitte"><a href="#${r.id}-ueberblick">Überblick</a>${r.bosses.map(b=>`<a href="#${r.id}-${b.id}">${b.name}</a>`).join('')}<a href="#${r.id}-quellen">Quellen</a></nav>
 <section class="ov" id="${r.id}-ueberblick"><h2>Überblick</h2><div class="cards">${r.overview.map(o=>`<div class="card"><h3>${o[0]}</h3><div>${o[1]}</div></div>`).join('')}</div></section>
 ${r.bosses.map((b,i)=>boss(r,b,i)).join('')}
 <section class="src" id="${r.id}-quellen"><h2>Quellen</h2><p>Abgerufen am 14.12.2026. Die Texte oben sind eigene Zusammenfassungen, die Grafiken eigene schematische Darstellungen. Fremde Inhalte und Bilder wurden nicht übernommen. Die Kürzel verweisen aus den Bossabschnitten hierher. Mehrere Seiten gehören Boost-Anbietern, das ist vermerkt.</p>
 <ol>${r.sources.map(s=>`<li id="${r.id}-q-${slug(s[0])}"><span class="tag">${s[0]}</span><a href="${s[2]}" rel="noopener">${s[1]}</a>${s[3]?` <small>${s[3]}</small>`:''}</li>`).join('')}</ol></section></article>`}

$('#raids').innerHTML=R.map(raid).join('');
$('#tabs').innerHTML=R.map(r=>`<a href="#${r.id}" data-r="${r.id}"><b>${r.short}</b><small>${r.facts[0][0]} Spieler · ${r.facts[1][0]} ${r.facts[1][0]==='1'?'Boss':'Bosse'}</small></a>`).join('');

function route(){const h=decodeURIComponent(location.hash.slice(1));let r=R.find(x=>h===x.id||h.startsWith(x.id+'-'))||R[0];
 document.querySelectorAll('.raid').forEach(a=>a.hidden=a.id!==r.id);
 document.querySelectorAll('#tabs a').forEach(a=>a.setAttribute('aria-current',a.dataset.r===r.id?'page':'false'));
 document.title=r.name+' – Raid-Guides WoW Forever';
 if(h&&h!==r.id){const t=document.getElementById(h);if(t)t.scrollIntoView();}else window.scrollTo(0,0);}
addEventListener('hashchange',route);route();
}

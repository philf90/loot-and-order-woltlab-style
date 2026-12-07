#!/usr/bin/env python3
"""List the CSS classes found in a saved, rendered HTML page (e.g. Playwright's page.content()).

For every class token: number of elements, tag of the first element, the enclosing page region
(#pageHeader, #content, sidebar, footer boxes …), the line of the first occurrence and a shortened
opening tag as evidence. Used for docs/reference/woltlab-6.2.9-forum-selectors.md.

Usage: python3 -I scripts/extract-selectors.py page.html [class-regex]
Output: tab-separated lines: class, count, tag, region, line, evidence
"""
import sys, re
from html.parser import HTMLParser
VOID={'area','base','br','col','embed','hr','img','input','link','meta','source','track','wbr'}
class P(HTMLParser):
    def __init__(s):
        super().__init__(convert_charrefs=True); s.stack=[]; s.found={}; s.line=0
    def handle_starttag(s,tag,attrs):
        a=dict(attrs); cls=(a.get('class') or '').split()
        path=[x for x in s.stack]
        region=next((r for r in reversed(path) if r), '')
        for c in cls:
            if c not in s.found:
                snip='<'+tag+''.join(f' {k}="{(v or "")[:60]}"' for k,v in attrs if k in('id','class','data-template','role','aria-label','data-object-id','data-thread-id','data-board-id','data-is-sticky','data-is-closed'))+'>'
                s.found[c]={'n':0,'tag':tag,'region':region,'snip':snip,'line':s.getpos()[0]}
            s.found[c]['n']+=1
        mark=''
        if a.get('id') in ('main','content','pageHeader','pageFooter','pageNavigation') or 'sidebar' in cls or 'boxesFooterBoxes' in cls or 'boxesSidebarRight' in cls:
            mark='#'+a['id'] if a.get('id') else '.'+'.'.join(cls[:2])
        if tag not in VOID: s.stack.append(mark or (path[-1] if path else ''))
    def handle_endtag(s,tag):
        if tag not in VOID and s.stack: s.stack.pop()
f=sys.argv[1]; pat=re.compile(sys.argv[2]) if len(sys.argv)>2 else None
p=P(); p.feed(open(f,encoding='utf-8').read())
for c,v in sorted(p.found.items(), key=lambda x:x[1]['line']):
    if pat and not pat.search(c): continue
    print(f"{c}\t{v['n']}\t{v['tag']}\t{v['region']}\tL{v['line']}\t{re.sub(r'data:image[^\"]*','data:…',v['snip'])[:150]}")

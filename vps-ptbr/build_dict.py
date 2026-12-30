import json,os,re,subprocess,sys
from pathlib import Path
from html.parser import HTMLParser
from revisao import revisar
HERE=Path(__file__).resolve().parent; R=f'{HERE.parent.as_posix()}/'; T=f'{HERE.as_posix()}/data/'
sys.stdout.reconfigure(encoding='utf-8')
left=json.load(open(T+'left.json',encoding='utf-8'))
P=[s for s,f in sorted(left['php'],key=lambda x:x[1])]; J=[s for s,f in sorted(left['js'],key=lambda x:x[1])]; B=[s for s,f in json.load(open(T+'blade2.json',encoding='utf-8'))]
raw=json.load(open(T+'raw.json',encoding='utf-8'))
norm=lambda s: s.replace('{}{}','{}')
src=[]
for fn in('d1','d2','d3'):
    for l in open(T+fn+'.txt',encoding='utf-8'):
        l=l.rstrip('\n'); k,t=l.split('|',1); s={'P':P,'J':J,'B':B}[k[0]][int(k[1:])]
        src.append((k,norm(s),t))
for l in open(T+'d4.txt',encoding='utf-8'):
    k,t=l.rstrip('\n').split('|',1); m=[x for x in raw if x.startswith(k)]
    if len(m)>1: m=[min(m,key=len)] if k in m else m
    assert len(m)==1,(k,m); src.append(('R',m[0],t))
src+=[('X','The {} may not be greater than :max characters.','{} não pode ter mais de :max caracteres.'),('X','The name must be at least :min characters.','O nome deve ter pelo menos :min caracteres.'),('X','The name may not be greater than :max characters.','O nome não pode ter mais de :max caracteres.'),('X','The description may not be greater than :max characters.','A descrição não pode ter mais de :max caracteres.')]
src+=[('X',a,b) for a,b in [('Downloading configuration files','Baixando os arquivos de configuração'),('Updating environment configuration','Atualizando a configuração do ambiente'),('Pulling Docker images','Baixando as imagens Docker'),('Stopping containers','Parando os containers'),('Starting new containers','Iniciando os novos containers'),('Upgrade complete','Atualização concluída')]]
rd=lambda f:[l.rstrip('\n') for l in open(T+f,encoding='utf-8')]
A,N,G=rd('audit_source.txt'),rd('novel.txt'),json.load(open(T+'slogans.json',encoding='utf-8'))
for l in rd('tA.txt'): k,t=l.split('|',1); src.append(('A'+k,re.sub(r'\s+',' ',A[int(k)-1]).strip(),t))
for l in rd('tN.txt'): k,t=l.split('|',1); src.append(('N'+k,N[int(k)-1],t))
for l in rd('tS.txt'): k,t=l.split('|',1); src.append(('S'+k,G[int(k)],t))
for l in rd('words.txt'): k,t=l.split('|',1); src.append(('W',k,t))
for l in rd('manual.txt'): k,t=l.split('|',1); src.append(('M',k,t))
todo={r[0]:r[3] for r in (l.split('\t',3) for l in rd('todo.txt'))}
for l in rd('tF.txt'): k,t=l.split('|',1); src.append(('F'+k,todo[k],t))
for l in rd('frases.txt'): k,t=l.split(' => ',1); src.append(('M',k,t))
inner=dict(l.split('|',1) for l in rd('inner.txt')); actions=dict(l.split('|',1) for l in rd('audit.txt'))
for k in ('resources','resource','environments','environment','projects','servers','sources','variables','deployments','again.'):
    if k in inner: src.append(('W',k,inner[k]))
src+=[('Q',a,b) for a,b in [('{} icon','Ícone de {}'),('Open {}','Abrir {}'),('Copy {}','Copiar {}'),('Delete {}','Excluir {}'),('Search {}','Buscar {}'),('Select {}','Selecionar {}'),('Show {}','Mostrar {}'),('Hide {}','Ocultar {}')]]
src=[(k,s,revisar(s,t)) for k,s,t in src]
ph=lambda s: re.sub(r'(?<![\w:]):(attribute|max|min|value|size|other|values)\b','{}',s)
pairs={}
bad=0
for k,s,t in src:
    if ph(s).replace('{#}','{}').count('{}')!=ph(t).count('{}'): bad+=1; print('PLACEHOLDER',k,s[:90],'=>',t[:90])
    pairs[s]=t
lang=json.loads(subprocess.run([os.environ.get('PHP','php'),'-r','$o=[];foreach(glob("lang/en/*.php") as $f){$e=include $f;$p=@include "lang/pt-br/".basename($f);foreach($e as $k=>$v)if(is_string($v)&&isset($p[$k])&&$p[$k]!==$v)$o[]=[$v,$p[$k]];}echo json_encode($o);'],cwd=R,capture_output=True).stdout)
class S(HTMLParser):
    def __init__(s): super().__init__(convert_charrefs=True); s.o=[]; s.g=[]
    def handle_starttag(s,t,a): s.g.append(t); s.o.append(None)
    def handle_endtag(s,t): s.g.append('/'+t); s.o.append(None)
    def handle_data(s,d): s.o.append(d)
def seg(x):
    p=S(); p.feed(x); p.close(); return p.g,p.o
ws=lambda s:' '.join(s.split())
exact={}; pat=[]
def add(e,t,strong,force=False):
    e2=ph(e)
    if re.search(r'<[a-z/][^>]*>',e):
        ge,oe=seg(e); gt,ot=seg(t)
        if ge==gt and len(oe)==len(ot):
            for a,b in zip(oe,ot):
                if a and b and ws(a): add(a.strip(),b.strip(),strong)
        return
    num=[x=='{#}' for x in re.findall(r'\{#?\}',e2)]; e2=e2.replace('{#}','{}')
    if e2.count('{}')==0 and re.search(r'(?<![\w:]):[a-z_]{2,}',e2) and not strong: return
    if '{}' in e2:
        if not strong: return
        t2=ph(t)
        if e2.endswith(' '): e2+='{}'; t2+='{}'

        if e2.startswith('The {}') and t2.startswith('{}'): t2='O campo '+t2
        parts=[ws(p) if i in(0,) else p for i,p in enumerate(e2.split('{}'))]
        if not force and len(''.join(parts).strip())<4: return
        chunks=[re.escape(p).replace('/','\\/').replace('\\ ',' ').replace("\\'","'").replace('\\"','"').replace('\\#','#').replace('\\&','&').replace('\\~','~').replace('\\-','-') for p in e2.strip().split('{}')]
        rx=chunks[0]+''.join(('(\\d[\\d.,]*)' if i<len(num) and num[i] else '(.+?)')+c for i,c in enumerate(chunks[1:]))
        pat.append(['^'+rx+'$',t2.strip(),int(not force and len(re.findall(r'[A-Za-z]{2,}',e2.replace('{}',' ')))<2),max((x.strip() for x in ' '.join(e2.split()).split('{}')),key=len)]); return
    if strong and e.endswith((' ',"'",'(')) and len(e.strip())>=6:
        pat.append(['^'+re.sub(r'\\([ \'"#&~-])',r'\1',re.escape(e)).replace('/','\\/')+'(.+)$',t+'{}',int(len(e.split())<2),ws(e)]); return
    k=ws(e)
    if not re.search('[A-Za-z]{2}',k) or k==ws(t): return
    if not strong and ' ' not in k: return
    exact.setdefault(k,ws(t))
for k,s,t in src:
    if k[0]=='P' and 483<=int(k[1:])<=558: continue
    if s.startswith(' '): continue
    add(s,t,True,k=='M' and len(s)>5)
for e,t in lang: add(e,t,False)
pat.sort(key=lambda x:-len(re.sub(r'\(\.\+\??\)','',x[0])))
seen=set(); pat=[x for x in pat if not (x[0] in seen or seen.add(x[0]))]
chain=[(a,b,exact[b]) for a,b in exact.items() if b in exact and exact[b]!=b]
print('chains',chain[:10])
js=open(HERE/'ptbr.src.js',encoding='utf-8').read()
out=js.replace('__EXACT__',json.dumps(exact,ensure_ascii=False,separators=(',',':'))).replace('__INNER__',json.dumps(inner,ensure_ascii=False,separators=(',',':'))).replace('__ACTIONS__',json.dumps(actions,ensure_ascii=False,separators=(',',':'))).replace('__PATTERNS__',json.dumps(pat,ensure_ascii=False,separators=(',',':')))
open(R+'public/ptbr/ptbr.js','w',encoding='utf-8',newline='\n').write(out)
print('exact',len(exact),'patterns',len(pat),'bytes',len(out.encode()),'bad',bad)

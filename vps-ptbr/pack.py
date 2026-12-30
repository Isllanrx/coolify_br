import io,shutil,subprocess,sys,tarfile
from pathlib import Path
HERE=Path(__file__).resolve().parent; R=str(HERE.parent); OUT=Path(sys.argv[2]); TAG=sys.argv[1]
g=lambda *a: subprocess.run(['git','-C',R,'-c','core.autocrlf=false',*a],capture_output=True,check=True).stdout
tree='HEAD'
names=lambda f:[x for x in g('diff','--name-only','--diff-filter='+f,TAG,tree).decode().split('\n') if x and x.split('/')[0] in('app','config','lang','resources','public')]
D=OUT/'package'; shutil.rmtree(D,ignore_errors=True); D.mkdir(parents=True)
for ref,flt,sub in((tree,'AM','ptbr'),(TAG,'M','base')):
    want=set(names(flt)); n=0
    for m in (t:=tarfile.open(fileobj=io.BytesIO(g('archive',ref,'app','config','lang','resources/views','public')))):
        if m.name in want:
            b=t.extractfile(m).read(); assert b'\r\n' not in b,m.name
            o=D/sub/m.name; o.parent.mkdir(parents=True,exist_ok=True); o.write_bytes(b); n+=1
    assert n==len(want),(n,len(want)); print(sub,n)
for f in('coolify-ptbr','coolify-ptbr.service','coolify-ptbr.timer'): shutil.copy(HERE/'server'/f,D/f)
def flt(i): i.uid=i.gid=0; i.uname=i.gname='root'; i.mode=0o755 if i.isdir() or i.name.endswith('/coolify-ptbr') else 0o644; return i
with tarfile.open(D.parent/'package.tgz','w:gz') as t: t.add(D,arcname='.',filter=flt)
print('D',names('DR'))

import json
import os
import subprocess
import sys
from pathlib import Path

from revisao import revisar

RAIZ = Path(__file__).resolve().parent.parent
PHP = os.environ.get("PHP", "php")
LER = '$o=[];foreach(glob("lang/pt-br/*.php") as $f){$e=@include "lang/en/".basename($f);$o[basename($f)]=[$e,include $f];}echo json_encode($o);'


def literal(texto):
    return "'" + texto.replace("\\", "\\\\").replace("'", "\\'") + "'"


def ler():
    return json.loads(subprocess.run([PHP, "-r", LER], cwd=RAIZ, capture_output=True, check=True).stdout)


def revisar_php():
    total = 0
    for nome, (en, pt) in ler().items():
        arquivo = RAIZ / "lang/pt-br" / nome
        texto = arquivo.read_text(encoding="utf-8")
        for chave, valor in pt.items():
            novo = revisar(en[chave], valor) if isinstance(valor, str) and isinstance(en.get(chave), str) else valor
            if novo == valor:
                continue
            antes = f"{literal(chave)} => {literal(valor)},"
            if texto.count(antes) != 1:
                sys.exit(f"{nome}: {chave}: {texto.count(antes)} ocorrências")
            texto = texto.replace(antes, f"{literal(chave)} => {literal(novo)},")
            total += 1
        arquivo.write_text(texto, encoding="utf-8", newline="\n")
    return total


def revisar_json():
    arquivo = RAIZ / "lang/pt-br.json"
    en = json.loads((RAIZ / "lang/en.json").read_text(encoding="utf-8"))
    pt = json.loads(arquivo.read_text(encoding="utf-8"))
    novo = {k: revisar(en.get(k, k), v) for k, v in pt.items()}
    texto = arquivo.read_text(encoding="utf-8")
    for k, v in pt.items():
        if novo[k] != v:
            texto = texto.replace(f"{json.dumps(k, ensure_ascii=False)}: {json.dumps(v, ensure_ascii=False)}", f"{json.dumps(k, ensure_ascii=False)}: {json.dumps(novo[k], ensure_ascii=False)}")
    if json.loads(texto) != novo:
        sys.exit("lang/pt-br.json: valor não substituído")
    arquivo.write_text(texto, encoding="utf-8", newline="\n")
    return sum(novo[k] != v for k, v in pt.items())


if __name__ == "__main__":
    print("php", revisar_php(), "json", revisar_json())

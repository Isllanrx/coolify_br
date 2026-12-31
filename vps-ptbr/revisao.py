import re
from pathlib import Path

DADOS = Path(__file__).resolve().parent / "data" / "revisao.txt"
EXATOS = dict(l.split(" => ", 1) for l in DADOS.read_text(encoding="utf-8").splitlines() if " => " in l)

DETERMINANTES = [("às", "aos"), ("das", "dos"), ("nas", "nos"), ("as", "os"), ("à", "ao"), ("da", "do"), ("na", "no"), ("a", "o"),
                 ("uma", "um"), ("nenhuma", "nenhum"), ("esta", "este"), ("desta", "deste"), ("nesta", "neste"), ("essa", "esse"),
                 ("próxima", "próximo"), ("última", "último"), ("outra", "outro"), ("nova", "novo"), ("novas", "novos"),
                 ("várias", "vários"), ("pela", "pelo"), ("pelas", "pelos"), ("todas", "todos"), ("ativas", "ativos")]
ADJETIVOS = "bloquead|parad|encontrad|bem-sucedid|iniciad|cancelad|colocad|ignorad|extern|desativad|ativad|excluíd|públic|executad|ativ|simultâne|concluíd|únic|antig|estátic|basead|permitid|enfileirad"

CONCORDANCIA = [("deploys ativos serão paradas", "deploys ativos serão parados"), ("Compose bruto estão ativadas", "Compose bruto estão ativados"),
                ("então não foi iniciada novamente", "então não foi iniciado novamente"), ("quando ela terminar", "quando ele terminar"),
                ("deploys públicos de PR estão desativadas", "deploys públicos de PR estão desativados"),
                ("deploys públicos de PR estão ativadas", "deploys públicos de PR estão ativados"),
                ("deploys públicos de PR foram desativadas", "deploys públicos de PR foram desativados"),
                ("colocou este deploy na fila, portanto ela", "colocou este deploy na fila, portanto ele"),
                ("imagem Docker detectada", "imagem Docker detectado")]


def caixa(origem, novo):
    return novo[0].upper() + novo[1:] if origem[:1].isupper() else novo


def trocar(padrao, novo, texto):
    return re.sub(padrao, lambda m: caixa(m.group(0), m.expand(novo)), texto, flags=re.I)


def masculino(texto):
    alvo = r"(?:re)?implantaç(?:ão|ões)"
    for _ in range(3):
        for f, m in DETERMINANTES:
            texto = trocar(rf"\b{f}\b(?= (?:(?:próxim|últim|outr|nov)[oa]s? )?{alvo})", m, texto)
    texto = re.sub(rf"({alvo}(?: de prévia| de PR| do Coolify| em massa| na fila)?(?: (?:foi|foram|está|estão|é|são|serão|será|não foi|são sempre))?) ((?:{ADJETIVOS}))a(s?)\b", r"\1 \2o\3", texto, flags=re.I)
    texto = trocar(r"\breimplantações\b", "novos deploys", texto)
    texto = trocar(r"\breimplantação\b", "novo deploy", texto)
    texto = trocar(r"\bimplantações\b", "deploys", texto)
    texto = trocar(r"\bimplantação\b", "deploy", texto)
    for antes, depois in CONCORDANCIA:
        texto = texto.replace(antes, depois)
    return texto


TERMOS = [(r"\bGitHub Apps\b", "Apps do GitHub"), (r"\bGitHub App\b", "App do GitHub"),
          (r"\bGitLab Apps\b", "Apps do GitLab"), (r"\bGitLab App\b", "App do GitLab"),
          (r"\b(Apps?) (Git(?:Hub|Lab|ea))\b", r"\1 do \2"), (r"\b(Apps?) Git\b(?! do)", r"\1 do Git"),
          (r"\bdo Github\b", "do GitHub"), (r"\bCanal preview\b", "Canal de prévia"),
          (r"\b(registro|token) do tunnel\b", r"\1 do túnel"),
          (r"\batacante", "invasor"), (r"\binvasors\b", "invasores"), (r"\bhífens\b", "hifens"),
          (r"\bdeploy key\b", "chave de deploy"), (r"\bSomente (?:runtime|em execução)\"", 'Somente na execução"'),
          (r"\b(nome do|um|o) resolver\b(?= (?:pode|personalizado))", r"\1 resolvedor"),
          (r"\batualização contínua \(rolling update\)", "atualização gradual (rolling update)"),
          (r"\b(vers(?:ão|ões)) menor(?:es)?\b", r"\1 secundária"), (r"\bmenu Healthcheck\b", "menu Verificação de saúde"),
          (r"\bas roles dele\b", "as funções dele"),
          (r"(?<![-/:.])\bSentinel\b(?![-/:])", "Sentinela")]

PREVIAS = [(r"\bum preview manual\b", "uma prévia manual"), (r"\b(d|n|)o preview\b", r"\1a prévia"), (r"\b(d|n|)os previews\b", r"\1as prévias"),
           (r"\baos previews\b", "às prévias"), (r"\bum preview\b", "uma prévia"), (r"\beste preview\b", "esta prévia"),
           (r"\bpreview importado\b", "prévia importada"), (r"\bpreviews públicos\b", "prévias públicas"),
           (r"\bpreviews adicionados\b", "prévias adicionadas"), (r"\bpreviews\b", "prévias"), (r"\bpreview\b", "prévia"),
           (r"\b(prévia) como implantado\b", r"\1 como implantada"),
           (r"\bmanualmente são tratados\b", "manualmente são tratadas"), (r"\bas prévias atuais\b", "as prévias atuais")]


def revisar(en, pt):
    chave = " ".join(en.split())
    if chave in EXATOS:
        return EXATOS[chave]
    pt = re.sub(
        r"\bcontêiner(es)?\b", lambda m: caixa(m.group(0), "containers" if m.group(1) else "container"), pt, flags=re.I)
    if re.search(r"health", en, re.I):
        pt = trocar(r"\bintegridade\b", "saúde", pt)
    if re.search(r"passkey", en, re.I):
        pt = trocar(r"\bchaves de acesso\b", "passkeys", pt)
        pt = trocar(r"\bchave de acesso\b", "passkey", pt)
    if re.search(r"\blabels?\b", en, re.I) and not re.search(r"link|button", en, re.I):
        pt = trocar(r"\brótulos\b", "labels", pt)
        pt = trocar(r"\brótulo\b", "label", pt)
    if re.search(r"\bsources?\b", en, re.I) and not re.search(r"open.source|data source|source code", en, re.I):
        pt = trocar(r"(?<!código-)(?<!código )\bfontes\b", "origens", pt)
        pt = trocar(r"(?<!código-)(?<!código )\bfonte\b", "origem", pt)
    if re.search(r"deploy", en, re.I):
        pt = masculino(pt)
    if re.search(r"deprecated", en, re.I):
        pt = trocar(r"\bobsolet([oa]s?)\b", r"descontinuad\1", pt)
    if re.search(r"\bstacks?\b", en, re.I):
        pt = trocar(r"\bpilhas\b", "stacks", pt)
        pt = trocar(r"\bpilha\b", "stack", pt)
    for padrao, novo in TERMOS:
        pt = trocar(padrao, novo, pt)
    if re.search(r"preview", en, re.I):
        for padrao, novo in PREVIAS:
            pt = trocar(padrao, novo, pt)
    return pt

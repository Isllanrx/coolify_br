import json
import selectors
import subprocess
import sys
import time
from collections import defaultdict, deque

JANELA_S = 3600
REINICIOS = 3
DOENTE_S = 300
SILENCIO_S = 6 * 3600
NOVA_TENTATIVA_S = 600
PHP = "/data/coolify-alerta/enviar.php"
SOB_DEMANDA = "/data/coolify-alerta/sob-demanda.json"


def log(**campos):
    print(json.dumps(campos, ensure_ascii=False), flush=True)


def identificar(atributos):
    return {
        "projeto": atributos.get("coolify.projectName") or "Coolify",
        "nome": atributos.get("coolify.resourceName") or atributos.get("name", "?"),
        "uuid": atributos.get("coolify.applicationUuid", ""),
    }


class Vigia:
    def __init__(self, enviar, sob_demanda=None, ligar=None):
        self.enviar = enviar
        self.sob_demanda = sob_demanda or {}
        self.ligar = ligar
        self.inicios = defaultdict(deque)
        self.doentes = {}
        self.bloqueado = {}

    def evento(self, acao, container, atributos, agora):
        unidade = self.sob_demanda.get(f"{atributos.get('coolify.projectName')}/{atributos.get('coolify.environmentName')}")
        if unidade:
            if acao == "start":
                self.ligar(unidade)
            return
        if acao == "start":
            fila = self.inicios[container]
            fila.append(agora)
            while fila and agora - fila[0] > JANELA_S:
                fila.popleft()
            if len(fila) >= REINICIOS:
                self.avisar(identificar(atributos), "loop", "Em loop", "está reiniciando sem parar",
                            f"Ligou {len(fila)} vezes na última hora e não se mantém de pé.", agora)
        elif acao == "health_status: unhealthy":
            self.doentes.setdefault(container, (agora, identificar(atributos)))
        elif acao in ("health_status: healthy", "die", "destroy"):
            self.doentes.pop(container, None)
            if acao == "destroy":
                self.inicios.pop(container, None)

    def verificar(self, agora):
        for desde, alvo in list(self.doentes.values()):
            if agora - desde >= DOENTE_S:
                self.avisar(alvo, "doente", "Sem resposta", "não está respondendo",
                            f"Está ligado, mas falha na verificação de saúde há mais de {DOENTE_S // 60} minutos.", agora)
        for container, fila in list(self.inicios.items()):
            if agora - fila[-1] > JANELA_S:
                del self.inicios[container]

    def avisar(self, alvo, tipo, situacao, titulo, texto, agora):
        chave = (alvo["projeto"], alvo["nome"], tipo)
        if self.bloqueado.get(chave, 0) > agora:
            return
        enviado = self.enviar({
            "assunto": f"{situacao}: {alvo['nome']} ({alvo['projeto']})",
            "situacao": situacao,
            "tom": "erro",
            "titulo": f"{alvo['nome']} {titulo}",
            "texto": texto,
            "uuid": alvo["uuid"],
            "dados": {"Projeto": alvo["projeto"], "Serviço": alvo["nome"]},
        })
        self.bloqueado[chave] = agora + (SILENCIO_S if enviado else NOVA_TENTATIVA_S)


def enviar(aviso):
    assunto = aviso["assunto"]
    try:
        with open(PHP, encoding="utf-8") as arquivo:
            codigo = arquivo.read()
        r = subprocess.run(
            ["docker", "exec", "-e", f"ALERTA={json.dumps(aviso, ensure_ascii=False)}", "coolify",
             "php", "artisan", "tinker", f"--execute={codigo}"],
            capture_output=True, text=True, timeout=90)
    except (OSError, subprocess.TimeoutExpired) as erro:
        log(nivel="erro", assunto=assunto, erro=str(erro)[:200])
        return False
    ok = "ALERTA_OK" in r.stdout
    log(nivel="info" if ok else "erro", assunto=assunto, resultado=(r.stdout + r.stderr).strip()[-200:])
    return ok


def ligar(unidade):
    r = subprocess.run(["systemctl", "start", "--no-block", unidade], capture_output=True, text=True, timeout=20)
    if r.returncode:
        log(nivel="erro", unidade=unidade, erro=r.stderr.strip()[-200:])


def ler_sob_demanda():
    try:
        with open(SOB_DEMANDA, encoding="utf-8") as arquivo:
            return json.load(arquivo)
    except FileNotFoundError:
        return {}


def main():
    vigia = Vigia(enviar, ler_sob_demanda(), ligar)
    comando = ["docker", "events", "--filter", "type=container", "--format", "{{json .}}"]
    for acao in ("start", "die", "destroy", "health_status"):
        comando += ["--filter", f"event={acao}"]
    fluxo = subprocess.Popen(comando, stdout=subprocess.PIPE)
    presos = subprocess.run(["docker", "ps", "--no-trunc", "--filter", "health=unhealthy", "--format",
                             '{{.ID}}|{{.Names}}|{{.Label "coolify.projectName"}}|{{.Label "coolify.resourceName"}}|{{.Label "coolify.applicationUuid"}}|{{.Label "coolify.environmentName"}}'],
                            capture_output=True, text=True, timeout=60)
    for linha in presos.stdout.splitlines():
        container, nome, projeto, recurso, uuid, ambiente = linha.split("|")
        vigia.evento("health_status: unhealthy", container,
                     {"name": nome, "coolify.projectName": projeto, "coolify.resourceName": recurso,
                      "coolify.applicationUuid": uuid, "coolify.environmentName": ambiente}, time.time())
    log(nivel="info", msg="vigia iniciado")
    seletor = selectors.DefaultSelector()
    seletor.register(fluxo.stdout, selectors.EVENT_READ)
    resto = b""
    while True:
        if seletor.select(timeout=30):
            bloco = fluxo.stdout.read1(65536)
            if not bloco:
                log(nivel="erro", msg="docker events encerrou")
                sys.exit(1)
            *linhas, resto = (resto + bloco).split(b"\n")
            for linha in filter(None, linhas):
                item = json.loads(linha)
                vigia.evento(item["Action"], item["Actor"]["ID"], item["Actor"]["Attributes"], time.time())
        vigia.verificar(time.time())


if __name__ == "__main__":
    main()

import unittest

import vigia

A = {"name": "x", "coolify.projectName": "gcar", "coolify.resourceName": "api"}


class Testes(unittest.TestCase):
    def setUp(self):
        self.enviados = []
        self.ok = True
        self.v = vigia.Vigia(lambda aviso: self.enviados.append(aviso["assunto"]) or self.ok)

    def test_loop_avisa_uma_vez_por_silencio(self):
        for t in range(0, 300, 10):
            self.v.evento("start", "c1", A, t)
        self.assertEqual(self.enviados, ["Em loop: api (gcar)"])

    def test_deploys_com_containers_novos_nao_sao_loop(self):
        for t in range(10):
            self.v.evento("start", f"c{t}", A, t)
        self.assertEqual(self.enviados, [])

    def test_reinicios_espacados_nao_sao_loop(self):
        for t in range(0, 20000, 2000):
            self.v.evento("start", "c1", A, t)
        self.assertEqual(self.enviados, [])

    def test_doente_so_depois_de_cinco_minutos(self):
        self.v.evento("health_status: unhealthy", "c1", A, 0)
        self.v.verificar(200)
        self.assertEqual(self.enviados, [])
        self.v.verificar(301)
        self.assertEqual(self.enviados, ["Sem resposta: api (gcar)"])

    def test_recuperado_nao_avisa(self):
        self.v.evento("health_status: unhealthy", "c1", A, 0)
        self.v.evento("health_status: healthy", "c1", A, 60)
        self.v.verificar(1000)
        self.assertEqual(self.enviados, [])

    def test_falha_de_envio_tenta_de_novo(self):
        self.ok = False
        self.v.evento("health_status: unhealthy", "c1", A, 0)
        self.v.verificar(301)
        self.v.verificar(400)
        self.v.verificar(950)
        self.assertEqual(len(self.enviados), 2)

    def test_ambiente_sob_demanda_liga_e_nao_avisa(self):
        ligados = []
        v = vigia.Vigia(lambda aviso: self.enviados.append(aviso) or True, {"gcar/staging": "x.service"}, ligados.append)
        for t in range(5):
            v.evento("start", "c1", {**A, "coolify.environmentName": "staging"}, t)
        v.evento("health_status: unhealthy", "c1", {**A, "coolify.environmentName": "staging"}, 5)
        v.verificar(1000)
        self.assertEqual((self.enviados, set(ligados)), ([], {"x.service"}))


if __name__ == "__main__":
    unittest.main()

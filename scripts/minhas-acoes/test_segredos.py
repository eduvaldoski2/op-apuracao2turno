#!/usr/bin/env python3
"""Confere que a busca de segredos acha o que deve e não acusa o que é normal. Valores montados na hora, todos falsos."""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import segredos  # noqa: E402


def tipos(texto):
    return {t for _, _, t in segredos.examina("x", texto)}


A = "A" * 40
assert tipos("k = " + "AKIA" + "ABCDEFGHIJKLMNOP") == {"chave da AWS"}
assert tipos("ghp_" + "a1" * 18) == {"token do GitHub"}
assert tipos("-----BEGIN " + "PRIVATE KEY-----\n" + A) == {"chave privada"}
assert "segredo escrito no código" in tipos("$senha = '" + "x9" * 8 + "';")
assert "segredo escrito no código" in tipos("'api_key' => '" + "q7" * 8 + "'")
assert tipos("alguem" + "@gmail" + ".com") == {"e-mail pessoal"}
assert tipos("123.456." + "789-00") == {"CPF"}
for normal in ("dono@teste.invalid", "avisos@oficinapolitica.com.br", "$token = $_POST['csrf'];", "'senha' => $p('senha')", "password: ${{ secrets.X }}", "token='abc'"):
    assert not tipos(normal), (normal, tipos(normal))
assert segredos.PROIBIDOS.search("api/config.php") and segredos.PROIBIDOS.search("a/painel.sqlite") and not segredos.PROIBIDOS.search("investimentos/_lib.php")
print("busca de segredos: casos conferidos")

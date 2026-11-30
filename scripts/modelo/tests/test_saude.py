"""A nota de saúde calculada para o painel (fundamentos_cvm.saude) tem de ser igual à do estudo (empresas.tabela).

Uso: python3 scripts/modelo/tests/test_saude.py [PASTA_DOS_DADOS_SINTETICOS]"""
import sys
from pathlib import Path

import numpy as np

aqui = Path(__file__).resolve().parents[1]
sys.path[:0] = [str(aqui), str(aqui.parent)]
import empresas  # noqa: E402
import fundamentos_cvm as fc  # noqa: E402

pasta = Path(sys.argv[1] if len(sys.argv) > 1 else "/tmp/sint") / "bruto"
anos = range(2010, 2027)


class Locais:
    def cvm(self, tipo, ano):
        a = pasta / f"{tipo.lower()}_cia_aberta_{ano}.zip"
        return str(a) if a.exists() else None


raiz, setor = empresas.cadastro(Locais(), anos)
todos = empresas.periodos(Locais(), set(raiz.values()), anos)
# metade das empresas passa a valer como banco, para exercitar as duas contas
for i, c in enumerate(sorted(set(raiz.values()))):
    if i % 2:
        setor[c] = "bancos"
t = empresas.tabela(todos, setor)
n = difs = 0
for l in t.itertuples():
    ref = l.ref.strftime("%Y-%m-%d")
    meus = {r: p for (c, r), p in todos.items() if c == l.cnpj}
    s = fc.saude(meus, ref, l.financeira)
    n += 1
    a, b = l.saude, np.nan if s["nota"] is None else s["nota"]
    if not (np.isnan(a) and np.isnan(b)) and not abs(a - b) < 1e-3:
        difs += 1
        if difs <= 5:
            print("diferente:", l.cnpj, ref, a, b)
print(f"períodos comparados: {n}; de bancos: {int(t.financeira.sum())}; com nota: {int(t.saude.notna().sum())}; diferentes: {difs}")
sys.exit(1 if difs or not n else 0)

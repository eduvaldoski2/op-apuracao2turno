"""Travas da atualização automática dos balanços (empresas inventadas)."""
import os
import sys

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..", "scripts"))
from fundamentos_cvm import motivo_para_manter  # noqa: E402

emp = lambda ref="2026-09-30", lucro=1.0: {"ref": ref, "ttm": {"lucro_ctrl": lucro}}
antigo = {"empresas": {f"T{i:03d}3": emp() for i in range(20)}}
novo = dict(antigo["empresas"])
feitos = 0


def confere(cond, nome):
    global feitos
    feitos += 1
    if not cond:
        print("  FALHOU:", nome)
        sys.exit(1)


confere(motivo_para_manter(antigo, novo, []) is None, "sem mudança, pode trocar")
confere(motivo_para_manter(None, novo, []) is None, "primeira geração")
confere(motivo_para_manter(antigo, {**novo, "T0003": emp("2026-12-31")}, []) is None, "balanço mais novo entra")
confere("baixaram" in motivo_para_manter(antigo, novo, ["x.zip"]), "download falhado mantém o anterior")
confere("mais antigo" in motivo_para_manter(antigo, {**novo, "T0003": emp("2026-06-30")}, []), "não volta no tempo")
confere("sumiriam" in motivo_para_manter(antigo, {t: v for t, v in list(novo.items())[4:]}, []), "não perde empresas")
confere(motivo_para_manter(antigo, {t: v for t, v in list(novo.items())[2:]}, []) is None, "até três saídas são aceitas")
confere("lucro" in motivo_para_manter(antigo, {t: (emp(lucro=None) if i < 6 else v) for i, (t, v) in enumerate(novo.items())}, []), "não perde o lucro de várias")
print(f"{feitos} verificações, nenhuma falha")

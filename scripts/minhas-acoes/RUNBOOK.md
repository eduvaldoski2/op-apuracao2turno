# Como operar e testar

## Testes
```
sh tests/painel/roda.sh                      # PHP; pasta temporária e dados inventados
cd scripts/modelo && python3 tests/test_laboratorio.py && python3 tests/test_snapshot.py
bash scripts/modelo/tarefa.sh <pasta>        # no GitHub Actions: inclui o estudo com dados reais
```
Ver o painel localmente: `sh tests/painel/monta_site.sh /tmp/site` e `php -S 127.0.0.1:8199 -t /tmp/site /tmp/site/roteador.php`.

## Antes de publicar (cada item precisa de autorização do dono)
1. Conferir no servidor: versão do SQLite (3.27 ou mais) e extensões do PHP.
2. Copiar o banco real para fora do servidor e contar ordens, lançamentos e saldo.
3. Publicar a versão aprovada. A primeira abertura faz a cópia automática e migra.
4. Conferir contagens e saldo. Informar a validade das ordens e conferir os lançamentos "a conferir".
5. Observar um dia inteiro de tarefa automática.

## Voltar atrás
- Banco: `php investimentos/cron/restaura.php` lista as cópias; com o nome, restaura (o atual é guardado antes).
- Código: reverter o commit publicado. Banco migrado + código antigo não foi ensaiado: restaurar o banco junto.
- Lançamentos feitos depois da cópia se perdem na restauração: anotar antes.

## Simulação
- Preparar, ligar, pausar, desligar e limites: Ajustes, "Automação em simulação".
- Carteira travada por incidente: conferir a divergência, usar "Destravar" com o motivo; ela volta desligada.
- Batimento do piloto aparece na tela Automação.

## Pesquisa
- O teste semanal do painel registra tentativas e candidatas; ver Ajustes, "Pesquisa de estratégias".
- Experimentos com dados fotografados: ver `scripts/modelo/CHANGELOG.md`.

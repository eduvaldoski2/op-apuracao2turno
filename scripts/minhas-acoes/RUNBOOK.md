# Como operar e testar

## Testes
```
sh tests/painel/roda.sh                      # PHP; pasta temporária e dados inventados
bash scripts/minhas-acoes/analise.sh          # análise estática
python3 scripts/minhas-acoes/segredos.py      # segredos e dados pessoais no repositório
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

## Testes automáticos no GitHub
`.github/workflows/minhas-acoes-testes.yml` roda a cada envio ao ramo `investimentos-agentes-dev` que mexa no painel, no modelo ou nestes documentos. Para rodar, a mensagem do commit **não** pode ter `[skip ci]`.

## Segundo fator
- Ligar: Ajustes, "Segundo fator", "Preparar"; cadastrar a chave no aplicativo de códigos e digitar o código.
- Perdeu o celular: no servidor, `php investimentos/cron/segundo_fator_desliga.php` (só pela linha de comando).
- Cinco códigos errados bloqueiam por 15 minutos.

## Referência de venda
Aparece na Carteira (posições e compras em aberto) quando há pelo menos 250 pregões de histórico e casos suficientes. Usa o histórico diário de 5 anos, guardado por 3 horas. Se a fonte falhar, usa o último guardado; sem nenhum, a referência não aparece e o resto da tela funciona.

## Simulação
- Preparar, ligar, pausar, desligar e limites: Ajustes, "Automação em simulação".
- Carteira travada por incidente: conferir a divergência, usar "Destravar" com o motivo; ela volta desligada.
- Batimento do piloto aparece na tela Automação.

## Pesquisa
- O teste semanal do painel registra tentativas e candidatas; ver Ajustes, "Pesquisa de estratégias".
- Experimentos com dados fotografados: ver `scripts/modelo/CHANGELOG.md`.

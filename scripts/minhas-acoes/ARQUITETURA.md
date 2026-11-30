# Onde roda e quem pode o quê

```
Navegador do dono ── HTTPS (Cloudflare) ── Hospedagem: PHP + SQLite
                                            ├─ painel.sqlite     carteira real (registro)
                                            ├─ paper.sqlite      simulação (ainda só no ramo)
                                            ├─ pesquisa.sqlite   laboratório (ainda só no ramo)
                                            └─ tarefa automática a cada 15 min
                                                 │
                    preços (fonte gratuita, com atraso), CDI (Banco Central), CVM
GitHub (repositório público)
  ├─ main                         publica na hospedagem
  ├─ investimentos-agentes-dev    testes automáticos, só leitura
  └─ modelo-dev → modelo-log      pesquisa com dados públicos
Corretora: nenhuma ligação.
```

## Permissões
| Quem | Pode | Não pode |
|---|---|---|
| Dono | tudo na tela; autorizar publicação, aprovação, limites | |
| Tarefa automática | buscar preços, avisar, copiar o banco, rodar a simulação | confirmar execução, mexer em saldo real, aprovar regra |
| Simulação | comprar e vender com dinheiro inventado, dentro dos limites | falar com corretora |
| Pesquisa | registrar testes e candidatas | mudar limite, capital ou aprovação |
| Testes no GitHub | ler o código | publicar, usar segredo, acessar o site |
| Pesquisa no GitHub | ler dados públicos e gravar o próprio relatório | ver dados da carteira |

import json
p='esplanada/_dados.json'
raw=open(p,encoding='utf-8').read(); d=json.loads(raw)
for g in d['grupos']:
    for pa in g['pastas']:
        for n in pa['nomes']:
            if n['nome']=='Domingos Neto':
                n['obs']='Escolhido por Lula em reunião com o PSD na noite de 11/12, segundo a imprensa. Sem anúncio oficial do Planalto.'
                n['fonte']='Correio do Povo (12/12), Jornal do Comércio (12/12)'
d['atualizacoes'][:0]=[
 {"data":"13/12","edicao":"07h","t":"Lula viaja ao G20 sem anunciar ministros e diz que fecha o governo na volta","fina":"O presidente afirmou na live de sábado (12) que anunciará os partidos aliados e os ministros do PT depois de voltar dos Estados Unidos.","url":"https://g1.globo.com/politica/noticia/2026/12/12/lula-live-sabado-anuncio-ministros.ghtml","materia":""},
 {"data":"12/12","edicao":"07h","t":"Domingos Neto é escolhido para a Agricultura, segundo a imprensa","fina":"O PSD indicou o deputado cearense para o lugar de André de Paula. Não há anúncio oficial do Planalto.","url":"https://www.correiodopovo.com.br/not%C3%ADcias/pol%C3%ADtica/lula-escolhe-domingos-neto-como-novo-ministro-da-agricultura-1.1772582","materia":""}]
d['atualizado']='13/12/2026'; d['edicao']='07h'
ind=2 if '\n  "' in raw else 1 if '\n "' in raw else None
open(p,'w',encoding='utf-8').write(json.dumps(d,ensure_ascii=False,indent=ind)+('\n' if raw.endswith('\n') else ''))

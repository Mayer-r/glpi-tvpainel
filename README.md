# Painel TV - Chamados (plugin GLPI)

Plugin para GLPI 10 que mostra numa TV os contadores da fila de suporte: chamados novos, chamados em atendimento e problemas abertos. A ideia é a equipe enxergar a fila sem precisar abrir o GLPI.

![Painel na TV](docs/painel.png)

Feito em PHP usando a API de plugins do GLPI; o painel é uma página única que consulta um endpoint JSON a cada 20 segundos.

## O que ele faz

- Três contadores em tela cheia, atualizados automaticamente
- O card pisca por um tempo quando o número muda, pra chamar atenção de quem está longe da TV
- Itens na lixeira não entram na contagem
- Se o GLPI cair, o painel continua mostrando o último valor e avisa no rodapé
- Se a sessão expirar, volta para a tela de login do GLPI

| Card | O que conta |
|---|---|
| Chamados novos | chamados com status Novo (1) |
| Chamados em atendimento | todos os outros, menos Fechado (6) |
| Problemas | problemas que não estão solucionados nem fechados |

O título de cada card pode ser trocado no `front/painel.php`. Na versão atual o terceiro card está com o título "Monitoramento".

## Controle de acesso

A mesma regra (`inc/acesso.php`) vale para o menu, para a página e para o endpoint dos contadores:

- precisa estar logado na interface padrão (central)
- perfis Self-Service são bloqueados, inclusive pelo nome do perfil
- o perfil precisa ter permissão de ver todos os chamados
- opcionalmente, dá pra limitar a uma lista de perfis no `config.php`

Quem não tem acesso não vê o menu e recebe 403 se tentar abrir a URL direto.

## Instalação

1. Copie a pasta para `glpi/plugins/tvpainel`
2. No GLPI, em Configurar > Plugins, instale e ative "Painel TV - Chamados"
3. O menu aparece em Assistência > Painel TV, com o botão para abrir o painel

Na TV, faça login no GLPI marcando "Lembrar de mim" e abra:

```
https://SEU-GLPI/plugins/tvpainel/front/painel.php
```

Para rodar num mini PC em modo quiosque:

```
chromium --kiosk --noerrdialogs --disable-infobars "https://SEU-GLPI/plugins/tvpainel/front/painel.php"
```

## Configuração

Tudo fica no `config.php`:

- `refresh_segundos`: intervalo de atualização
- `status_finalizado`: status que saem de "em atendimento". Se no seu fluxo Solucionado também conta como finalizado, use `[5, 6]`
- `problemas_status_fechados`: `[]` conta todos os problemas
- `entidades`: limita a algumas entidades (as filhas entram junto), ex. `[0]`
- `perfis_permitidos`: ids dos perfis que podem ver o painel. `[]` libera qualquer perfil que veja todos os chamados
- `perfis_bloqueados`: ids dos perfis que nunca veem o painel (Self-Service já é bloqueado pelo nome)
- `piscar_segundos`: quanto tempo o card pisca quando o número muda

Os status de chamado do GLPI são: 1 Novo, 2 Atribuído, 3 Planejado, 4 Pendente, 5 Solucionado, 6 Fechado. O id de um perfil aparece na URL ao abri-lo (`front/profile.form.php?id=4`).

## Compatibilidade

GLPI 10.0.x

## Autor

Rodrigo Mayer · [LinkedIn](https://www.linkedin.com/in/rodrigo-mayer-silveira-42940612a)

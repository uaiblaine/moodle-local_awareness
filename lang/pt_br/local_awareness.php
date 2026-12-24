<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Brazilian Portuguese language file
 *
 * @package    local_awareness
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['all'] = 'Todos';
$string['audience:btn:calculate'] = 'Calcular alcance';
$string['audience:btn:retry'] = 'Tentar novamente';
$string['audience:context_restrictions:hint'] = 'Estas regras restringem quando e onde o alerta aparece, mas não alteram o tamanho do público.';
$string['audience:context_restrictions:title'] = 'Restrições de exibição';
$string['audience:job_not_found'] = 'Trabalho de estimativa não encontrado.';
$string['audience:reach:label'] = 'Alcance estimado';
$string['audience:reach:value'] = '~ {$a} usuários';
$string['audience:rule:andmore'] = '{$a->names} e mais {$a->count}';
$string['audience:rule:cohorts'] = 'Pertence às coortes selecionadas';
$string['audience:rule:filter_category'] = 'Categoria: {$a}';
$string['audience:rule:filter_competency_rules'] = 'Requisito(s) de competência';
$string['audience:rule:filter_course'] = 'Curso: {$a}';
$string['audience:rule:filter_format'] = 'Formato do curso: {$a}';
$string['audience:rule:filter_groups'] = 'Pertence aos grupos: {$a}';
$string['audience:rule:filter_role'] = 'Possui os papéis selecionados';
$string['audience:rule:filter_theme'] = 'Tema: {$a}';
$string['audience:rule:pathmatch'] = 'Na URL: {$a}';
$string['audience:rule:reqcourse'] = 'Não concluiu o curso obrigatório';
$string['audience:rules_too_many'] = 'Há muitos filtros para estimar automaticamente — clique em "Calcular alcance" para rodar sob demanda.';
$string['audience:state:auto_pending'] = 'Calculando — atualizando conforme você ajusta os filtros…';
$string['audience:state:cached'] = 'Resultado calculado em {$a}.';
$string['audience:state:changed'] = 'As regras mudaram depois que este número foi calculado. Clique em "Calcular alcance" para atualizar.';
$string['audience:state:error'] = 'Falha ao estimar: {$a}';
$string['audience:state:error_noanswer'] = 'o servidor não retornou uma resposta.';
$string['audience:state:idle'] = 'O alcance ainda não foi calculado.';
$string['audience:state:manual_ready'] = 'Clique em "Calcular alcance" quando estiver pronto.';
$string['audience:state:queued'] = 'Calculando em segundo plano…';
$string['audience:state:timeout'] = 'O cálculo demorou mais do que o esperado. Tente novamente.';
$string['audience:state:wholesite'] = 'Nenhum filtro de público definido, então este é o total de usuários ativos do site. Calculado em {$a}.';
$string['audience:summary:categories'] = 'Categorias';
$string['audience:summary:cohorts'] = 'Coortes';
$string['audience:summary:competencies'] = 'Competências';
$string['audience:summary:courses'] = 'Cursos';
$string['audience:summary:formats'] = 'Formatos de curso';
$string['audience:summary:groups'] = 'Grupos';
$string['audience:summary:reqcourse'] = 'Curso exigido';
$string['audience:summary:role'] = 'Papel';
$string['audience:title'] = 'Estimativa de público';
$string['awareness:manage'] = 'Gerenciar alertas do site';
$string['awareness:managecourse'] = 'Gerenciar alertas em um curso';
$string['awareness:viewreports'] = 'Visualizar relatórios de alertas';
$string['awareness:viewreportscourse'] = 'Visualizar relatórios de alertas em um curso';
$string['booleanformat:false'] = 'Não';
$string['booleanformat:true'] = 'Sim';
$string['button:accept'] = 'Aceitar';
$string['button:close'] = 'Fechar';
$string['button:notnow'] = 'Agora não';
$string['cachedef_enabled_notices'] = 'Lista de alertas habilitados';
$string['cachedef_notice_view'] = 'Lista de alertas visualizados';
$string['cachedef_site_user_count'] = 'Contagem de usuários do site, que decide se a estimativa de público roda de forma interativa';
$string['carousel:choose'] = 'Escolher um slide';
$string['carousel:goto'] = 'Ir para o slide {$a}';
$string['carousel:label'] = 'Carrossel';
$string['carousel:next'] = 'Próximo slide';
$string['carousel:previous'] = 'Slide anterior';
$string['carousel:slide'] = 'Slide';
$string['carousel:slideof'] = 'Slide {$a->index} de {$a->total}';
$string['collision:badge'] = 'Concorrência';
$string['collision:badgetooltip'] = 'Este alerta repetível alcança as mesmas páginas que: {$a}. Como apenas um alerta é exibido por vez, eles vão se revezar interrompendo as mesmas pessoas.';
$string['collision:live'] = 'Atenção: este alerta repetível alcança as mesmas páginas que: {$a}. Como apenas um alerta é exibido por vez, eles vão se revezar interrompendo as mesmas pessoas.';
$string['collision:redacted:group'] = 'um alerta para grupos que você não pode acessar';
$string['collision:redacted:site'] = 'um alerta do site';
$string['collision:saved'] = 'Salvo. Este alerta repetível alcança as mesmas páginas que: {$a}. Como apenas um alerta é exibido por vez, eles vão se revezar interrompendo as mesmas pessoas.';
$string['confirmation:deletenotice'] = 'Você realmente deseja excluir o alerta "{$a}"?';
$string['confirmation:resetnotice'] = 'Perguntar de novo a todos sobre "{$a}"?

Quem já aceitou este alerta voltará a vê-lo e será solicitado a aceitá-lo outra vez. Os reconhecimentos já registrados são mantidos e continuam visíveis nos relatórios, mas deixam de valer como atuais.';
$string['course_search_placeholder'] = 'Escreva para buscar cursos...';
$string['coursenotices'] = 'Alertas';
$string['datasource:acknowledgednotices'] = 'Alertas confirmados';
$string['datasource:allnotices'] = 'Todos os alertas';
$string['datasource:dismissednotices'] = 'Alertas dispensados';
$string['datasource:linkhistory'] = 'Histórico de cliques em links';
$string['datasource:noticeviews'] = 'Visualizações de alertas';
$string['download:acknowledged'] = 'Reconhecidos - {$a->title} (alerta {$a->id})';
$string['download:course'] = 'Alertas - {$a->shortname} (curso {$a->id})';
$string['download:dismissed'] = 'Dispensados - {$a->title} (alerta {$a->id})';
$string['editor:action:preview'] = 'Pré-visualizar';
$string['editor:nav:howitworks'] = 'Como funciona';
$string['editor:nav:howitworks:body'] = 'Os filtros combinam por <b>interseção</b> — todos precisam casar. Coortes e cursos individuais usam <b>união</b> dentro do próprio campo.';
$string['editor:preview:empty'] = 'Este alerta ainda não tem conteúdo.';
$string['editor:preview:title'] = 'Pré-visualização';
$string['editor:saved'] = 'Salvo em {$a}';
$string['editor:section:appearance'] = 'Aparência do modal';
$string['editor:section:appearance:desc'] = 'Layout, posição na tela, entrada e tamanho da janela do alerta.';
$string['editor:section:audience'] = 'Público-alvo';
$string['editor:section:audience:desc'] = 'Para quem o alerta será exibido. Os filtros se combinam com E (interseção).';
$string['editor:section:behavior'] = 'Comportamento';
$string['editor:section:behavior:desc'] = 'Como o alerta aparece, repete e é dispensado.';
$string['editor:section:content'] = 'Conteúdo do alerta';
$string['editor:section:content:desc'] = 'O que será exibido no modal para o usuário.';
$string['editor:section:filters'] = 'Filtros de exibição';
$string['editor:section:filters:desc'] = 'Refine onde, na plataforma, o alerta é disparado.';
$string['editor:status:blocked'] = 'Publicado · ninguém está vendo';
$string['editor:status:draft'] = 'Rascunho · não publicado';
$string['editor:status:live'] = 'Ao vivo · em exibição';
$string['editor:subtitle'] = 'Crie um modal contextual que aparecerá para os usuários conforme as regras estabelecidas abaixo.';
$string['editor:title:create'] = 'Cadastrar alerta';
$string['editor:title:edit'] = 'Editar alerta';
$string['editor:unsaved'] = 'Alterações não salvas';
$string['editor:warning:window_expired'] = 'Este alerta deixou de ser exibido em {$a}. Ninguém o verá até que a data de expiração seja movida.';
$string['editor:warning:window_inverted'] = 'A data de início é igual ou posterior à de expiração, então este alerta nunca poderá ser exibido. Corrija as datas em Comportamento.';
$string['entity_acknowledgement'] = 'Confirmação';
$string['entity_linkhistory'] = 'Clique em link';
$string['entity_notice'] = 'Alerta';
$string['entity_noticeview'] = 'Visualização de alerta';
$string['event:acknowledge'] = 'Alerta reconhecido';
$string['event:clicklink'] = 'Link do alerta clicado';
$string['event:create'] = 'Alerta criado';
$string['event:delete'] = 'Alerta excluído';
$string['event:disable'] = 'Alerta desabilitado';
$string['event:dismiss'] = 'Alerta dispensado';
$string['event:enable'] = 'Alerta habilitado';
$string['event:estimateaudience'] = 'Estimativa de público solicitada';
$string['event:leftbehind'] = 'Alerta deixado por um curso excluído';
$string['event:reset'] = 'Alerta redefinido';
$string['event:update'] = 'Alerta atualizado';
$string['filter_category'] = 'Categoria';
$string['filter_category_help'] = 'Limita o alerta aos cursos que estão diretamente nas categorias selecionadas.

Um curso em uma subcategoria não conta: selecione também a subcategoria. A lista mostra o caminho completo de cada categoria, para distinguir duas categorias com o mesmo nome.

**Exemplo**: com "Ciências" selecionada, o alerta aparece nos cursos de "Ciências" e não nos de "Ciências / Biologia".';
$string['filter_competency'] = 'Competências';
$string['filter_competency_add'] = 'Adicionar competências';
$string['filter_competency_help'] = 'Filtra este alerta com base na proficiência do usuário em competências. Esse filtro funciona apenas em páginas de curso (requer contexto de curso).

Quando competências são selecionadas, cada regra verifica se o usuário é proficiente ou não em determinada competência dentro do curso atual. No modo padrão, o status de proficiência do usuário deve corresponder exatamente à configuração definida em cada regra.

Quando a opção “Proficiente em todas” está habilitada, o usuário deve ser proficiente em todas as competências selecionadas, independentemente das configurações individuais de cada regra.';
$string['filter_competency_picker_addselected'] = 'Adicionar selecionadas';
$string['filter_competency_picker_framework'] = 'Quadro de competências';
$string['filter_competency_picker_loaderror'] = 'Não foi possível carregar a lista de competências.';
$string['filter_competency_picker_nocompetencies'] = 'Nenhuma competência encontrada.';
$string['filter_competency_picker_nocourselinked'] = 'Este curso não tem competências vinculadas, então não há o que escolher. Vincule competências ao curso primeiro.';
$string['filter_competency_picker_noframeworks'] = 'Nenhum quadro de competências disponível.';
$string['filter_competency_picker_title'] = 'Selecionar competências';
$string['filter_competency_proficient'] = 'Proficiente';
$string['filter_competency_remove'] = 'Remover';
$string['filter_competency_requireall'] = 'Proficiente em todas as competências selecionadas';
$string['filter_competency_requireall_help'] = 'Quando habilitado e houver mais de uma competência selecionada, o alerta será exibido apenas se o usuário for proficiente em todas as competências selecionadas.';
$string['filter_competency_rules_error'] = 'Não foi possível exibir as competências selecionadas.';
$string['filter_course'] = 'Cursos';
$string['filter_courseformat'] = 'Formato do curso';
$string['filter_role'] = 'Papel';
$string['filter_role_context'] = 'Contexto do papel';
$string['filter_role_context:category'] = 'Categoria de curso';
$string['filter_role_context:course'] = 'Curso';
$string['filter_role_context:system'] = 'Sistema';
$string['filter_role_context_help'] = 'Onde o leitor precisa ter um dos papéis selecionados para que a regra de papel o inclua.

* **Todos**: um papel atribuído em qualquer contexto. Um papel atribuído em um curso só conta enquanto a inscrição do leitor nesse curso estiver ativa. Todo usuário logado também conta como tendo o Papel padrão para todos usuários e o Papel padrão da página principal (normalmente Usuário autenticado e Usuário autenticado na página inicial), então selecionar qualquer um deles alcança todos os usuários logados.
* **Sistema**: apenas papéis atribuídos no nível do sistema, mais o Papel padrão para todos usuários.
* **Categoria de curso**: apenas papéis atribuídos em uma categoria de curso; quando há categorias escolhidas em "Filtros de exibição", apenas nelas.
* **Curso**: apenas papéis atribuídos no próprio curso, não em suas atividades, e só enquanto a inscrição do leitor nesse curso estiver ativa; quando há cursos ou categorias escolhidos em "Filtros de exibição", apenas nesses cursos e nos cursos dessas categorias.

Quando usar cada uma:

* Um alerta para todos que lecionam em algum curso do site: **Curso**.
* Um alerta para os gestores do site: **Sistema**.
* Um alerta para os coordenadores de uma unidade: **Categoria de curso**, com a categoria dela escolhida.
* Um alerta para todos os usuários logados: **Todos**, com o Papel padrão para todos usuários selecionado.

**Exemplo**: com o papel Professor e o contexto **Curso**, um professor cuja inscrição foi suspensa ou terminou deixa de receber o alerta, embora o papel continue atribuído a ele; o mesmo vale para quem recebeu o papel em um curso sem estar inscrito nele.

Não muda nada enquanto nenhum papel estiver selecionado. O usuário visitante não conta como tendo nenhum dos dois papéis padrão.';
$string['filter_theme'] = 'Tema';
$string['filters'] = 'Filtros';
$string['manage:actions:menu'] = 'Ações de {$a}';
$string['manage:actions:named'] = '{$a->action}: {$a->title}';
$string['manage:deliveryoff'] = 'Os alertas estão desligados em todo o site: ninguém recebe nenhum, seja qual for o status.';
$string['manage:deliveryoff:ask'] = 'Peça a um administrador do site para ligá-los.';
$string['manage:deliveryoff:setting'] = 'Abrir a configuração que os liga';
$string['manage:empty:filtered'] = 'Nenhum alerta corresponde a estes filtros.';
$string['manage:empty:none'] = 'Nenhum alerta foi cadastrado ainda.';
$string['manage:filter:clear'] = 'Limpar filtros';
$string['manage:filter:name'] = 'Pesquisar por nome';
$string['manage:filter:nameplaceholder'] = 'Pesquisar por nome…';
$string['manage:filter:status:all'] = 'Todos';
$string['manage:filter:status:clash'] = 'Com conflito';
$string['manage:filter:validity:all'] = 'Todas';
$string['manage:lede'] = 'Alertas modais exibidos aos usuários quando as regras coincidem.';
$string['manage:lede:course'] = 'Alertas exibidos nas páginas deste curso, para quem consegue abri-las. Um alerta de curso não aparece em nenhum outro lugar.';
$string['manage:loaderror'] = 'Não foi possível atualizar a lista. Os alertas abaixo podem não corresponder aos filtros.';
$string['manage:resultcount'] = 'Alertas encontrados: {$a}';
$string['manage:scope:course'] = 'Curso: {$a}';
$string['manage:scope:orphan'] = 'Um curso que não existe mais';
$string['manage:stat:clash'] = 'Conflitos';
$string['manage:stat:draft'] = 'Rascunhos';
$string['manage:stat:live'] = 'Alertas ativos';
$string['manage:stat:reach'] = 'Alcance somado';
$string['manage:table:caption'] = 'Alertas do site';
$string['message:audience_ready:body'] = 'A estimativa de público de "{$a->title}" terminou. Ela alcança cerca de {$a->count} usuários.';
$string['message:audience_ready:subject'] = 'Estimativa de público pronta: {$a->title}';
$string['messageprovider:audience_estimate_ready'] = 'Estimativa de público concluída';
$string['modal:checkboxtext'] = 'Li e compreendi o alerta.';
$string['notice:activefrom'] = 'Ativo desde';
$string['notice:activefrom_help'] = 'A data e a hora a partir das quais o alerta é exibido.

Antes disso, o alerta fica na lista como "Agendado" e ninguém o vê. Precisa ser anterior a "Expiração".

**Exemplo**: para anunciar desde segunda-feira uma manutenção marcada para sexta, informe segunda-feira, 08:00. O horário é o do seu próprio fuso.';
$string['notice:animation'] = 'Animação de entrada';
$string['notice:animation:fade'] = 'Esmaecer';
$string['notice:animation:none'] = 'Nenhuma';
$string['notice:animation:slide'] = 'Deslizar';
$string['notice:animation:spring'] = 'Mola';
$string['notice:animation:zoom'] = 'Ampliar';
$string['notice:animation_help'] = 'Como o diálogo chega à tela.

- **Nenhuma**: aparece de uma vez.
- **Esmaecer**: fica visível aos poucos.
- **Deslizar**: entra pela borda mais próxima da posição, e pelo topo quando está centralizado.
- **Ampliar**: cresce até o tamanho final.
- **Mola**: cresce até o tamanho final e se acomoda com um pequeno balanço.

Quando usar cada uma:

- Um alerta exibido com frequência, ou uma mensagem séria: **Nenhuma** ou **Esmaecer**.
- Um Cartão ou uma Faixa: **Deslizar**, que mostra de onde veio.
- Uma comemoração ou um convite: **Ampliar** ou **Mola**.

**Exemplo**: uma Faixa no rodapé com **Deslizar** sobe da borda inferior.

Quem pediu movimento reduzido no dispositivo vê um esmaecer simples, seja qual for a escolha aqui.';
$string['notice:audience'] = 'Público-alvo';
$string['notice:audience:cohorts'] = 'Coortes: {$a}';
$string['notice:audience:computed'] = 'Calculado em {$a}';
$string['notice:audience:failed'] = 'Não foi possível calcular a estimativa de público de "{$a}". O valor anterior, se houver, foi mantido; tente novamente mais tarde.';
$string['notice:audience:groups'] = 'Grupos: {$a}';
$string['notice:audience:hiddengroup'] = 'um grupo que você não pode ver';
$string['notice:audience:never'] = 'Não calculado';
$string['notice:audience:pending'] = 'Calculando…';
$string['notice:audience:queued'] = 'A estimativa de público de "{$a}" está rodando em segundo plano. Você será notificado quando terminar.';
$string['notice:audience:recalculate'] = 'Recalcular público';
$string['notice:audience:recalculated'] = 'A estimativa de público de "{$a}" está atualizada.';
$string['notice:audience:stale'] = 'Filtros mudaram desde {$a}';
$string['notice:audience:value'] = '~ {$a} usuários';
$string['notice:behaviour'] = 'Comportamento';
$string['notice:behaviour:none'] = 'Sem comportamento especial';
$string['notice:behaviour:repeat'] = 'Repete a cada {$a}';
$string['notice:bgimage'] = 'Imagem';
$string['notice:bgimage:required'] = 'O layout Imagem precisa de uma imagem.';
$string['notice:bgimage_help'] = 'Envie uma imagem para o diálogo. O que ela vira depende do layout: Clássico, Minimalista, Tela cheia e Cartão a mostram como um fundo suave atrás de todo o diálogo; Destaque, como uma faixa no topo com o título por cima; Dividido, como um painel ao lado do texto; e Imagem mostra só a imagem, e precisa de uma. Faixa, Vídeo e Carrossel não a usam.';
$string['notice:cohort'] = 'Coorte';
$string['notice:cohort:all'] = 'Todos os usuários';
$string['notice:content'] = 'Conteúdo';
$string['notice:content:linktexttoolong'] = 'O link que começa com "{$a->name}" tem {$a->length} caracteres de texto, e é possível guardar no máximo {$a->max}. Coloque o link em menos palavras.';
$string['notice:content:linktoolong'] = 'O endereço do link "{$a->name}" tem {$a->length} caracteres, e é possível guardar no máximo {$a->max}. Use um endereço mais curto.';
$string['notice:content:pastedgone'] = 'Uma imagem ou um arquivo colado de outro editor não pôde ser copiado para este texto. Remova-o e insira-o aqui novamente.';
$string['notice:content_help'] = 'O que o diálogo diz.

- O layout Imagem mostra só a imagem: ali, o que você escrever é opcional e é lido por leitores de tela como a descrição da imagem.
- Um pacote H5P colocado aqui pode ser aberto por qualquer usuário autenticado que tenha o endereço dele, mesmo que o alerta não seja dirigido a essa pessoa, esteja desabilitado ou tenha expirado. Não coloque nele material restrito.';
$string['notice:create'] = 'Criar novo alerta';
$string['notice:delete'] = 'Excluir alerta';
$string['notice:disable'] = 'Desabilitar alerta';
$string['notice:enable'] = 'Habilitar alerta';
$string['notice:expiry'] = 'Expiração';
$string['notice:expiry:notafterstart'] = 'A expiração precisa ser posterior a "Ativo desde", ou o alerta nunca será exibido.';
$string['notice:expiry_help'] = 'A data e a hora a partir das quais o alerta deixa de ser exibido.

Depois disso, o alerta continua na lista como "Expirado", com seus relatórios, até que alguém o exclua. Para exibi-lo de novo, mude esta data e salve. Precisa ser posterior a "Ativo desde".

**Exemplo**: para uma manutenção que termina no sábado às 12:00, informe sábado, 12:00.';
$string['notice:groups'] = 'Grupos';
$string['notice:groups:all'] = 'Todos no curso';
$string['notice:groups:own'] = 'Escolha ao menos um dos seus grupos';
$string['notice:groups_help'] = 'Somente os membros dos grupos selecionados recebem o alerta; deixe vazio para todos no curso. A lista oferece os grupos que você pode endereçar, como o Moodle decide: todos os grupos do curso, a menos que o curso use grupos separados e você não possa acessar todos, caso em que apenas os seus, e então é preciso escolher ao menos um deles: um alerta para todos no curso não é seu para publicar ou alterar. O modo de grupos do curso não precisa estar ligado para isso: ele governa como as atividades separam as pessoas, não a quem um alerta pode ser dirigido. Um alerta dirigido apenas a grupos que você não pode acessar não aparece para você na lista.';
$string['notice:insistence'] = 'Insistência';
$string['notice:insistence:acknowledge'] = 'Exige reconhecimento';
$string['notice:insistence:blocking'] = 'Bloqueante';
$string['notice:insistence:informational'] = 'Informativo';
$string['notice:insistence:notforlayout'] = 'O layout {$a} não tem espaço para a caixa de confirmação. Escolha outro layout, ou uma insistência menor.';
$string['notice:insistence:onlyinformational'] = 'O layout {$a} mostra um botão de fechar e nada mais, então só pode ser Informativo.';
$string['notice:insistence_help'] = 'O quanto o alerta é difícil de ultrapassar, e o que o leitor pode fazer em vez de aceitá-lo.

- **Informativo**: o leitor pode fechá-lo, inclusive clicando fora dele ou pressionando Esc. A dispensa é registrada.
- **Bloqueante**: clicar fora ou pressionar Esc não o fecha. O leitor escolhe "Aceitar" ou "Agora não", e um alerta que não foi aceito volta a ser exibido.
- **Exige reconhecimento**: como Bloqueante, e a caixa de reconhecimento precisa ser marcada antes que "Aceitar" fique disponível.

Quando usar cada uma:

- Uma notícia, um evento ou um lembrete: **Informativo**.
- Uma mudança que todos precisam conhecer: **Bloqueante**.
- Uma política cuja aceitação talvez precise ser comprovada depois: **Exige reconhecimento**.

**Exemplo**: uma nova política de privacidade como **Exige reconhecimento** lista no relatório quem marcou a caixa e quando.

Alguns layouts não aceitam todos os níveis. Nenhum nível encerra a sessão do leitor.';
$string['notice:modal_dimension_invalid'] = 'Valor inválido. Use um número seguido de px, %, vw ou vh (ex: 600px, 80%, 50vw).';
$string['notice:modal_height'] = 'Altura do modal';
$string['notice:modal_height_help'] = 'Altura personalizada do modal de alerta. Formatos aceitos: pixels (ex: 400px), porcentagem (ex: 70%) ou altura da viewport (ex: 50vh). Deixe em branco para tamanho padrão.';
$string['notice:modal_width'] = 'Largura do modal';
$string['notice:modal_width_help'] = 'A largura do diálogo. Deixe em branco para a largura do próprio layout.

- Pixels, como 600px.
- Uma porcentagem da janela, como 80% ou 50vw.

O diálogo nunca é mais largo que a tela do leitor. Em um celular a largura não é usada, e o diálogo ocupa a tela.

**Exemplo**: 900px para um alerta com uma tabela larga.

É usada pelos layouts Clássico, Destaque, Dividido, Vídeo e Carrossel. Os demais têm largura própria.';
$string['notice:notice'] = 'Alerta';
$string['notice:pathmatch:anywhere'] = 'Em todo o site';
$string['notice:perpetual'] = 'É perpétuo';
$string['notice:perpetual_help'] = 'Se o alerta é exibido sem data de término.

- **Sim**: é exibido até que alguém o desabilite ou exclua. "Ativo desde" e "Expiração" não são usados.
- **Não**: é exibido somente entre "Ativo desde" e "Expiração".

Quando usar cada uma:

- Uma política que todo usuário novo precisa ler: **Sim**.
- Uma manutenção, um evento ou um prazo: **Não**, para que ninguém precise se lembrar de retirá-lo.';
$string['notice:position'] = 'Posição na tela';
$string['notice:position:bottom'] = 'Rodapé';
$string['notice:position:bottomend'] = 'Rodapé, fim';
$string['notice:position:bottomstart'] = 'Rodapé, início';
$string['notice:position:center'] = 'Centro';
$string['notice:position:covered'] = 'A tela cheia ocupa a janela inteira, então não tem posição.';
$string['notice:position:notforlayout'] = 'O layout {$a} não cabe num canto. Escolha o centro, o topo ou o rodapé.';
$string['notice:position:onlyedges'] = 'O layout {$a} é uma faixa encostada no topo ou no rodapé. Escolha um dos dois.';
$string['notice:position:top'] = 'Topo';
$string['notice:position:topend'] = 'Topo, fim';
$string['notice:position:topstart'] = 'Topo, início';
$string['notice:position_help'] = 'Onde o diálogo fica na tela.

- **Centro**: no meio da janela.
- **Topo** e **Rodapé**: encostado nessa borda.
- **Topo, início**, **Topo, fim**, **Rodapé, início** e **Rodapé, fim**: os quatro cantos, só para o layout Cartão. Início é o lado em que a leitura começa: a esquerda em português.

Quando usar cada uma:

- Uma mensagem para ser lida antes de tudo: **Centro**.
- Um alerta curto que deixa a página visível: **Topo** ou **Rodapé**.
- Um lembrete que não atrapalha: um canto, com o layout Cartão.

**Exemplo**: um Cartão em **Rodapé, fim** para o convite de um evento.

O layout Faixa aceita somente **Topo** e **Rodapé**. O layout Tela cheia não tem posição.';
$string['notice:preview'] = 'Pré-visualizar o modal';
$string['notice:reqcourse'] = 'Requer conclusão do curso';
$string['notice:reqcourse:thiscourse'] = 'Este curso';
$string['notice:reqcourse_help'] = 'Mostra o alerta apenas a quem ainda não concluiu o curso selecionado. É uma regra de público, não uma frequência de exibição: com que frequência o alerta reaparece é definido pelo intervalo de reexibição, e quem conclui o curso deixa de o ver.';
$string['notice:reset'] = 'Perguntar a todos de novo';
$string['notice:resetinterval'] = 'Redefinir a cada';
$string['notice:resetinterval_help'] = 'Quanto tempo depois de o leitor fechar ou aceitar o alerta ele volta a ser exibido para essa pessoa.

- Com 0, não se repete.
- Com um período, a aceitação também deixa de valer quando o período termina, e o leitor é perguntado de novo.

Salvar, redefinir ou habilitar o alerta também o exibe novamente para todos.

**Exemplo**: 365 dias para uma política que precisa ser aceita todo ano.

Não pode ser alterado quando há um curso obrigatório selecionado.';
$string['notice:scope:thiscourse'] = 'Este alerta aparece na página principal deste curso, para quem consegue abri-la. Adicione uma regra de papel, de coorte ou de grupo para restringir mais; filtros de categoria, tema e formato de curso não se aplicam, e a página em que ele dispara não é sua para mudar.';
$string['notice:scope:thiscourse:label'] = 'Alcance';
$string['notice:slide:add'] = 'Adicionar {$a} slides';
$string['notice:slide:both'] = 'Um slide mostra uma imagem ou um vídeo, não os dois. Remova um deles.';
$string['notice:slide:caption'] = 'Legenda';
$string['notice:slide:delete'] = 'Remover slide';
$string['notice:slide:delete:name'] = 'Remover slide {$a}';
$string['notice:slide:image'] = 'Imagem';
$string['notice:slide:media'] = 'Mostra';
$string['notice:slide:media:image'] = 'Uma imagem';
$string['notice:slide:media:video'] = 'Um vídeo';
$string['notice:slide:movedown'] = 'Mover para baixo';
$string['notice:slide:movedown:name'] = 'Mover para baixo: slide {$a}';
$string['notice:slide:moveup'] = 'Mover para cima';
$string['notice:slide:moveup:name'] = 'Mover para cima: slide {$a}';
$string['notice:slide:number'] = 'Slide {$a}';
$string['notice:slide:repeated'] = 'Este slide aparece duas vezes. Recarregue a página e tente de novo.';
$string['notice:slide:video'] = 'Link do vídeo';
$string['notice:slides:required'] = 'Um carrossel precisa de pelo menos {$a} slides, cada um com uma imagem, um link de vídeo ou uma legenda.';
$string['notice:status'] = 'Status';
$string['notice:status:draft'] = 'Rascunho';
$string['notice:status:live'] = 'Ativo';
$string['notice:template'] = 'Layout';
$string['notice:template:banner'] = 'Faixa';
$string['notice:template:banner:desc'] = 'Uma faixa de uma linha encostada no topo ou no rodapé, com um fechar. Só Informativo.';
$string['notice:template:card'] = 'Cartão';
$string['notice:template:card:desc'] = 'Compacto, normalmente em um canto. Não tem espaço para a caixa de confirmação.';
$string['notice:template:carousel'] = 'Carrossel';
$string['notice:template:carousel:desc'] = 'Uma imagem ou vídeo por slide, com setas e legenda.';
$string['notice:template:classic'] = 'Clássico';
$string['notice:template:classic:desc'] = 'Um cabeçalho, o conteúdo e um rodapé.';
$string['notice:template:fullscreen'] = 'Tela cheia';
$string['notice:template:fullscreen:desc'] = 'Ocupa a janela inteira, para um texto longo como uma política. Não tem posição.';
$string['notice:template:hero'] = 'Destaque';
$string['notice:template:hero:desc'] = 'A imagem enviada como faixa no topo, com o título sobre ela.';
$string['notice:template:image'] = 'Imagem';
$string['notice:template:image:desc'] = 'Só a imagem enviada, com um botão de fechar flutuando no canto. Só Informativo.';
$string['notice:template:minimal'] = 'Minimalista';
$string['notice:template:minimal:desc'] = 'Uma caixa estreita sem enfeite: o título, o texto e os botões. Sem caixa de confirmação.';
$string['notice:template:split'] = 'Dividido';
$string['notice:template:split:desc'] = 'A imagem enviada como um painel ao lado do texto.';
$string['notice:template:video'] = 'Vídeo';
$string['notice:template:video:desc'] = 'Um player montado a partir do link de vídeo, no lugar da faixa de imagem.';
$string['notice:template_help'] = 'A forma do diálogo que o leitor vê. Seja qual for, ele escurece a página atrás e mantém o teclado dentro dele.

- **Clássico**: um cabeçalho, o conteúdo e um rodapé.
- **Destaque**: a imagem enviada como faixa no topo, com o título sobre ela. Sem imagem, fica como o **Clássico**.
- **Dividido**: a imagem enviada como um painel ao lado do texto. Sem imagem, o painel fica na cor do site.
- **Minimalista**: uma caixa estreita com o título, o texto e os botões. Não pode ser "Exige reconhecimento".
- **Tela cheia**: ocupa a janela inteira. Não tem posição.
- **Cartão**: uma caixa compacta, normalmente em um canto. Não pode ser "Exige reconhecimento".
- **Faixa**: uma faixa encostada no topo ou no rodapé, com o título, a primeira linha do texto e um botão de fechar. Só Informativo.
- **Imagem**: só a imagem enviada, com um botão de fechar no canto. O título e o texto são lidos por leitores de tela e não aparecem. Só Informativo.
- **Vídeo**: um player para o link do vídeo, no lugar da faixa de imagem. O filtro multimídia do site decide o que toca.
- **Carrossel**: uma imagem ou um vídeo por slide, com setas e legenda.

Quando usar cada uma:

- A maioria das mensagens: **Clássico**, ou **Destaque** e **Dividido** quando há uma imagem.
- Uma mensagem curta que não deve cobrir a página: **Cartão**, **Minimalista** ou **Faixa**.
- Um texto longo, como uma política: **Tela cheia**.
- Um cartaz que já traz o próprio texto: **Imagem**.
- Uma mensagem gravada: **Vídeo**. Vários assuntos em um só alerta: **Carrossel**.

**Exemplo**: um alerta de manutenção como **Faixa** no topo, e os novos termos de uso em **Tela cheia**.';
$string['notice:text:tag'] = 'Este texto tem um "<" colado ao caractere seguinte. O Moodle lê isso como o início de uma tag e o removeria, com o que vem depois. Coloque um espaço depois do "<" ou retire a tag.';
$string['notice:text:toolong'] = 'Isto tem {$a->length} caracteres, e é possível guardar no máximo {$a->max}. Encurte.';
$string['notice:title'] = 'Título';
$string['notice:validity'] = 'Vigência';
$string['notice:validity:current'] = 'Vigente';
$string['notice:validity:expired'] = 'Expirado';
$string['notice:validity:never'] = 'Nunca exibido: confira as datas';
$string['notice:validity:permanent'] = 'Permanente';
$string['notice:validity:scheduled'] = 'Agendado';
$string['notice:videourl'] = 'Link do vídeo';
$string['notice:videourl:invalid'] = 'Informe um endereço completo, começando com http:// ou https://.';
$string['notice:videourl:required'] = 'O layout Vídeo precisa de um link de vídeo.';
$string['notice:videourl_help'] = 'Um link para o vídeo: uma página do YouTube ou do Vimeo, ou um link direto para um arquivo MP4 ou WebM. O filtro multimídia do site monta o player, então toca o que os players do site permitem; um link que eles não tratam aparece como link. O vídeo nunca começa sozinho.';
$string['notification:coursenotfound'] = 'Esse link aponta para um curso que não existe mais. Os alertas que o curso deixou para trás estão listados aqui.';
$string['notification:nodeleteallowed'] = 'Exclusão de alerta não permitida';
$string['notification:noticedoesnotexist'] = 'O alerta não existe';
$string['notification:noupdateallowed'] = 'Atualização de alerta não permitida';
$string['notification:orphannotice'] = 'Este alerta pertencia a um curso que não existe mais. Nenhuma página pode exibi-lo, por isso ele não pode ser editado; ainda pode ser pré-visualizado, desabilitado ou excluído.';
$string['pathmatch'] = 'Aplicar à correspondência de URL';
$string['pathmatch_help'] = 'Alertas serão exibidos em qualquer página cuja URL corresponda a este valor. O valor é comparado com o endereço da página depois do endereço do site, incluindo os parâmetros após o ?, a partir do primeiro caractere.

Sem %, o valor precisa corresponder ao endereço inteiro: /course/view.php não corresponde a /course/view.php?id=2.

Com um % em qualquer posição do valor, cada % representa qualquer texto, e o valor só precisa corresponder ao início do endereço: /mod/%/view.php corresponde a /mod/forum/view.php?id=5 e também a /mod/forum/view.php/extra.

Alguns exemplos de valores incluem:

* /my/% - para corresponder ao Painel
* /course/view.php?id=2 - para corresponder a um curso específico
* /mod/forum/view.php% - para corresponder à lista de discussão do fórum
* /user/profile.php% - para corresponder à página de perfil do usuário

Se você deseja exibir um alerta na página inicial do site, você pode usar o valor: "FRONTPAGE".';
$string['pluginname'] = 'Alertas';
$string['privacy:metadata:action'] = 'Se o alerta foi dispensado (0) ou reconhecido (1)';
$string['privacy:metadata:breakdown'] = 'Detalhamento por regra da estimativa de público';
$string['privacy:metadata:criteria'] = 'Critérios de público enviados para a estimativa';
$string['privacy:metadata:criteriahash'] = 'Hash dos critérios de público, usado para reaproveitar uma estimativa idêntica';
$string['privacy:metadata:errormsg'] = 'Mensagem de erro registrada quando a estimativa falhou';
$string['privacy:metadata:firstname'] = 'Primeiro nome';
$string['privacy:metadata:hlinkid'] = 'ID do hiperlink que foi clicado';
$string['privacy:metadata:idnumber'] = 'Número de ID';
$string['privacy:metadata:jobid'] = 'Identificador do trabalho de estimativa de público';
$string['privacy:metadata:lastname'] = 'Sobrenome';
$string['privacy:metadata:local_awareness'] = 'Alertas do site, registrando o usuário que criou ou editou cada um por último';
$string['privacy:metadata:local_awareness_ack'] = 'Reconhecimento de alerta';
$string['privacy:metadata:local_awareness_audience_jobs'] = 'Trabalhos de estimativa de público';
$string['privacy:metadata:local_awareness_hlinks_his'] = 'Rastreamento de links';
$string['privacy:metadata:local_awareness_lastview'] = 'Última visualização do alerta';
$string['privacy:metadata:local_awareness_slides'] = 'Slides de carrossel dos alertas do site, registrando o usuário que criou ou editou cada um por último';
$string['privacy:metadata:local_awareness_slides:usermodified'] = 'ID do usuário que criou ou editou o slide por último';
$string['privacy:metadata:noticeid'] = 'ID do alerta a que o registro se refere';
$string['privacy:metadata:noticetitle'] = 'Título do alerta no momento do reconhecimento';
$string['privacy:metadata:resultcount'] = 'Número de usuários alcançados pela estimativa';
$string['privacy:metadata:status'] = 'Estado do trabalho de estimativa de público';
$string['privacy:metadata:timecompleted'] = 'Momento em que a estimativa terminou';
$string['privacy:metadata:timecreated'] = 'Momento em que o registro foi criado';
$string['privacy:metadata:timemodified'] = 'Momento da última alteração do registro';
$string['privacy:metadata:userid'] = 'ID do usuário';
$string['privacy:metadata:usermodified'] = 'ID do usuário que criou ou editou o alerta por último';
$string['privacy:metadata:username'] = 'Nome de usuário';
$string['report:acknowledge_desc'] = 'Lista de usuários que reconheceram o alerta.';
$string['report:acknowledged'] = 'Alertas confirmados para: {$a}';
$string['report:button:ack'] = 'Relatório de reconhecimentos';
$string['report:button:dis'] = 'Relatório de dispensas';
$string['report:course'] = 'Reconhecimentos e dispensas de alertas';
$string['report:course_desc'] = 'Todos os reconhecimentos e dispensas registrados nos alertas deste curso.';
$string['report:dismissed'] = 'Alertas dispensados para: {$a}';
$string['report:dismissed_desc'] = 'Lista de usuários que dispensaram o alerta.';
$string['report_ack:action'] = 'Ação';
$string['report_ack:action_acknowledged'] = 'Confirmado';
$string['report_ack:action_dismissed'] = 'Dispensado';
$string['report_ack:firstname'] = 'Nome';
$string['report_ack:idnumber'] = 'Número de identificação';
$string['report_ack:lastname'] = 'Sobrenome';
$string['report_ack:noticetitle'] = 'Título do alerta (instantâneo)';
$string['report_ack:timecreated'] = 'Data';
$string['report_ack:username'] = 'Nome de usuário';
$string['report_lh:linktext'] = 'Texto do link';
$string['report_lh:linkurl'] = 'URL do link';
$string['report_lh:timecreated'] = 'Data do clique';
$string['report_notice:ack_count'] = 'Total de confirmações';
$string['report_notice:content'] = 'Conteúdo';
$string['report_notice:dismiss_count'] = 'Total de dispensas';
$string['report_notice:enabled'] = 'Habilitado';
$string['report_notice:forcelogout'] = 'Forçar logout';
$string['report_notice:forcelogout:deprecated'] = 'Forçar logout não tem mais efeito. Use Insistência; esta coluna é mantida para que relatórios existentes continuem mostrando o que o autor pediu originalmente.';
$string['report_notice:insistence'] = 'Insistência';
$string['report_notice:reqack'] = 'Requer confirmação';
$string['report_notice:reqcourse'] = 'Requer conclusão do curso';
$string['report_notice:resetinterval'] = 'Intervalo de redefinição';
$string['report_notice:timecreated'] = 'Data de criação';
$string['report_notice:timeend'] = 'Expiração';
$string['report_notice:timemodified'] = 'Data de modificação';
$string['report_notice:timestart'] = 'Ativo a partir de';
$string['report_notice:title'] = 'Título do alerta';
$string['report_nv:action'] = 'Última ação';
$string['report_nv:timecreated'] = 'Primeira visualização';
$string['report_nv:timemodified'] = 'Última visualização';
$string['scope:problem:filter_category'] = 'Uma das categorias selecionadas não está disponível.';
$string['scope:problem:filter_competency_rules'] = 'Uma das competências selecionadas não está disponível.';
$string['scope:problem:filter_course'] = 'Um dos cursos selecionados não está disponível.';
$string['scope:problem:filter_format'] = 'Um dos formatos de curso selecionados não está instalado.';
$string['scope:problem:filter_groups'] = 'Um dos grupos selecionados não é um que você possa endereçar.';
$string['scope:problem:filter_groups:own'] = 'Escolha ao menos um dos seus grupos. Neste curso você só pode se dirigir aos seus próprios grupos, não a todos no curso.';
$string['scope:problem:filter_role'] = 'Um dos papéis selecionados não está disponível.';
$string['scope:problem:filter_role_context'] = 'O contexto do papel não é uma das opções oferecidas.';
$string['scope:problem:filter_theme'] = 'Um dos temas selecionados não está instalado.';
$string['scope:problem:reqcourse'] = 'O curso exigido não está disponível.';
$string['scope:unoffered'] = 'Esta regra cita algo que você não pode ver ou que não existe mais, por isso o alerta não foi salvo. Marque a remoção dos valores indisponíveis para salvar sem eles, ou cancele para deixar o alerta como está.';
$string['scope:unoffered:changed'] = 'O que você pode ver desta regra mudou enquanto esta página estava aberta, por isso o alerta não foi salvo. Abra o alerta novamente para editá-lo como está agora.';
$string['scope:unoffered:label'] = '{$a}: valores indisponíveis';
$string['scope:unoffered:remove:course'] = 'Remover o que não posso ver ou o que não existe mais. O alerta poderá então ser exibido a mais pessoas, ou a todos no curso se não restar outra regra de público.';
$string['scope:unoffered:remove:everyone:course'] = 'Remover o que não posso ver ou o que não existe mais. Não resta outra regra de público, então o alerta será exibido a todos no curso.';
$string['scope:unoffered:remove:everyone:site'] = 'Remover o que não posso ver ou o que não existe mais. Não resta outra regra de público, então o alerta será exibido a todos os usuários do site, em todas as páginas que as demais regras permitirem.';
$string['scope:unoffered:remove:site'] = 'Remover o que não posso ver ou o que não existe mais. O alerta poderá então ser exibido a mais pessoas ou em mais páginas, ou a todos os usuários do site se não restar outra regra de público.';
$string['setting:allow_delete'] = 'Permitir exclusão de alerta';
$string['setting:allow_deletedesc'] = 'Se os autores podem excluir um alerta.

- Habilitado: a lista oferece "Excluir" em cada alerta. Um alerta excluído não tem mais relatórios e, com "Limpar informações relacionadas ao alerta excluído" habilitado, suas visualizações, reconhecimentos e cliques em links também são excluídos.
- Desabilitado: um alerta só pode ser desabilitado, e seus registros são mantidos.

Mantenha desabilitado quando os reconhecimentos forem a sua prova de que uma política foi aceita.';
$string['setting:allow_update'] = 'Permitir atualização de alerta';
$string['setting:allow_updatedesc'] = 'Se os autores podem alterar um alerta depois de criá-lo.

- Habilitado: um alerta pode ser editado. Cada vez que é salvo, ele é exibido novamente para todos e as aceitações anteriores deixam de contar como atuais.
- Desabilitado: um alerta salvo não pode mais ser editado, apenas habilitado, desabilitado ou redefinido. Para outro texto, crie outro alerta.

Desabilite quando o texto que as pessoas aceitaram não puder mudar.';
$string['setting:audience_sync_limit'] = 'Limite para estimativa de público interativa';
$string['setting:audience_sync_limitdesc'] = 'Em sites com no máximo esta quantidade de usuários a estimativa de público é interativa: o editor a atualiza conforme você muda os filtros, e "Calcular alcance" responde na hora. Acima disso nada disso ocorre — a estimativa roda apenas quando solicitada, em segundo plano, e depende do cron estar rodando. Só aumente este valor depois de cronometrar a estimativa no seu próprio site com o conjunto de filtros mais pesado: ela varre uma linha por usuário, então o custo cresce com o tamanho do site. Use 0 para nunca estimar de forma interativa.';
$string['setting:cleanup_deleted_notice'] = 'Limpar informações relacionadas ao alerta excluído';
$string['setting:cleanup_deleted_noticedesc'] = 'Requer "Permitir exclusão de alerta".
Se habilitado, outros detalhes relacionados ao alerta sendo excluído, como links, histórico de links, reconhecimento,
última visualização do usuário também serão excluídos';
$string['setting:enabled'] = 'Habilitado';
$string['setting:enableddesc'] = 'Se o site exibe alertas.

- Habilitado: cada alerta é exibido ao seu público.
- Desabilitado: nenhum alerta é exibido em nenhuma página, seja qual for o estado dele, e nada é registrado. Os alertas ainda podem ser criados e editados.

Desabilitar é a forma mais rápida de parar todos os alertas de uma vez.';
$string['setting:linkhistory_lifetime'] = 'Manter o histórico de cliques em links por';
$string['setting:linkhistory_lifetimedesc'] = 'Por quanto tempo é mantido o registro de um leitor que seguiu um link dentro de um alerta. O padrão é manter para sempre, então a atualização não descarta nada; escolher um período inicia uma limpeza noturna de tudo o que for mais antigo.';
$string['setting:managenotice'] = 'Gerenciar alerta';
$string['setting:settings'] = 'Configurações';
$string['task_estimate_audience'] = 'Estimar o público de um alerta';
$string['task_purge_audience_jobs'] = 'Expurgar trabalhos de estimativa de público já consumidos';
$string['task_purge_link_history'] = 'Limpar histórico antigo de cliques em links';

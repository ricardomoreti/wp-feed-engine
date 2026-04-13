=== Feed Engine ===
Contributors: ricardomoreti
Tags: rss, feed, auto post, import, syndication
Requires at least: 6.4
Tested up to: 6.5
Stable tag: 1.0.0
Requires PHP: 8.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ingestão automatizada de feeds RSS com filtragem inteligente por palavras-chave.

== Description ==

O **Feed Engine** é um plugin profissional para WordPress projetado para importar automaticamente conteúdo de múltiplos feeds RSS. Ele permite que você crie um agregador de notícias ou mantenha seu blog atualizado com conteúdo relevante de forma automatizada.

### Principais Recursos:
* **Filtragem Inteligente:** Importe apenas os posts que contêm palavras-chave específicas.
* **Sideload de Imagens:** Baixa automaticamente as imagens destacadas dos feeds originais para o seu servidor.
* **Atribuição de Fonte:** Adiciona automaticamente um link "nofollow" para a fonte original no final de cada post.
* **Controle de Batch:** Limite a quantidade de posts importados por feed em cada execução para não sobrecarregar o servidor.
* **Mapeamento de Categoria:** Escolha em qual categoria os rascunhos importados serão salvos.
* **Dashboard e Logs:** Acompanhe o total de posts importados, feeds ativos e um histórico detalhado de atividades diretamente no painel.

== Installation ==

1. Faça o upload da pasta `feed-engine` para o diretório `/wp-content/plugins/`.
2. Ative o plugin através do menu 'Plugins' no WordPress.
3. Navegue até o menu **Feed Engine** no painel administrativo.
4. Adicione as URLs dos feeds desejados (uma por linha).
5. (Opcional) Adicione palavras-chave para filtrar o conteúdo.
6. Clique em "Salvar Alterações". O plugin começará a importar automaticamente a cada hora.

== Frequently Asked Questions ==

= Os posts são publicados automaticamente? =
Não. Por segurança e controle de qualidade, todos os posts importados são salvos com o status de **Rascunho** (Draft). Você pode revisá-los e publicá-los manualmente.

= O plugin baixa as imagens para o meu servidor? =
Sim! O Feed Engine procura a imagem destacada no feed ou no conteúdo do post e faz o download (sideload) para a sua Biblioteca de Mídia, definindo-a como imagem destacada do rascunho.

= Como funciona a limpeza de rascunhos? =
O botão "Limpar Rascunhos Importados" apaga permanentemente (ignorando a lixeira) todos os posts que foram importados pelo plugin. Isso é útil para testes ou para limpar a base de dados.

== Changelog ==

= 1.0.0 =
* Lançamento da versão estável.
* Adicionado Dashboard de Estatísticas.
* Refatoração do Cron para maior compatibilidade com plugins de gerenciamento (WP Crontrol).
* Criação da documentação oficial (readme.txt).

= 0.8.0-alpha =
* Adicionado mapeamento de categorias.
* Failsafe do Cron adicionado ao painel administrativo.
* Botão de limpeza em massa de rascunhos.

= 0.7.0-alpha =
* Implementação do WP-Cron (execução de hora em hora).
* Sistema de logs de atividade integrado ao painel.

= 0.6.0-alpha =
* Adicionada atribuição automática de fonte.
* Implementado limite de batch (max items per feed).
* Adicionado delay anti-rate-limit no download de imagens.

= 0.5.0-alpha =
* Suporte a sideload de imagens (media_sideload_image).

= 0.4.0-alpha =
* Interface administrativa 100% nativa em PHP (remoção do React/Vite).

= 0.1.0-alpha =
* Estrutura inicial do plugin.

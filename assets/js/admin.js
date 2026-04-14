document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('feed-engine-settings-form');
    const syncBtn = document.getElementById('feed-engine-sync-btn');
    const cleanBtn = document.getElementById('feed-engine-clean-btn');
    const notice = document.getElementById('feed-engine-notice');
    const noticeText = document.getElementById('feed-engine-notice-text');
    const spinner = document.getElementById('feed-engine-spinner');
    const lastSyncLabel = document.getElementById('feed-engine-last-sync');

    if (!form || typeof feedEngineSettings === 'undefined') {
        return;
    }

    const { restUrl, syncUrl, cleanUrl, nonce } = feedEngineSettings;

    /**
     * Exibe uma notificação no padrão WordPress.
     * @param {string} message 
     * @param {string} type 'success' | 'error'
     */
    function showNotice(message, type = 'success') {
        notice.className = `notice is-dismissible notice-${type}`;
        noticeText.textContent = message;
        notice.style.display = 'block';

        // Remove a notificação após 5 segundos
        setTimeout(() => {
            notice.style.display = 'none';
        }, 5000);
    }

    /**
     * Converte o valor do textarea para um array, removendo linhas vazias.
     * @param {string} text 
     * @returns {string[]}
     */
    function parseTextarea(text) {
        return text.split('\n')
            .map(line => line.trim())
            .filter(line => line.length > 0);
    }

    // Salvar Configurações
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        
        const submitBtn = form.querySelector('input[type="submit"]');
        submitBtn.disabled = true;
        spinner.classList.add('is-active');

        const feedsUrls = parseTextarea(document.getElementById('feeds_urls').value);
        const filterKeywords = parseTextarea(document.getElementById('filter_keywords').value);
        const maxItemsPerFeed = parseInt(document.getElementById('max_items_per_feed').value, 10) || 10;
        const targetCategory = parseInt(document.getElementById('target_category').value, 10) || 0;
        const cronEnabled = document.getElementById('cron_enabled').checked ? 'on' : 'off';
        const cronInterval = document.getElementById('cron_interval').value;

        try {
            const response = await fetch(restUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': nonce
                },
                body: JSON.stringify({
                    feeds_urls: feedsUrls,
                    filter_keywords: filterKeywords,
                    max_items_per_feed: maxItemsPerFeed,
                    target_category: targetCategory,
                    cron_enabled: cronEnabled,
                    cron_interval: cronInterval
                })
            });

            if (!response.ok) {
                throw new Error('Erro ao salvar as configurações.');
            }

            const data = await response.json();
            
            // Atualiza os textareas com os dados sanitizados e deduplicados retornados pela API
            document.getElementById('feeds_urls').value = data.feeds_urls.join('\n');
            document.getElementById('filter_keywords').value = data.filter_keywords.join('\n');
            document.getElementById('max_items_per_feed').value = data.max_items_per_feed;
            document.getElementById('target_category').value = data.target_category;
            document.getElementById('cron_enabled').checked = data.cron_enabled === 'on';
            document.getElementById('cron_interval').value = data.cron_interval;

            showNotice('Configurações salvas com sucesso!', 'success');
            
            // Recarrega para atualizar o status do switch e o dashboard
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } catch (error) {
            console.error(error);
            showNotice('Ocorreu um erro ao salvar as configurações.', 'error');
        } finally {
            submitBtn.disabled = false;
            spinner.classList.remove('is-active');
        }
    });

    // Sincronizar Agora
    syncBtn.addEventListener('click', async function () {
        syncBtn.disabled = true;
        spinner.classList.add('is-active');

        try {
            const response = await fetch(syncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': nonce
                }
            });

            if (!response.ok) {
                throw new Error('Erro ao sincronizar.');
            }

            const data = await response.json();
            
            showNotice(`Sincronização concluída! ${data.inserted_count} novos posts criados.`, 'success');
            
            // Atualiza a data de última sincronização e recarrega a página para mostrar o novo log
            const now = new Date();
            lastSyncLabel.textContent = now.toLocaleString('pt-BR');
            
            setTimeout(() => {
                window.location.reload();
            }, 1500);

        } catch (error) {
            console.error(error);
            showNotice('Ocorreu um erro ao sincronizar os feeds.', 'error');
        } finally {
            syncBtn.disabled = false;
            spinner.classList.remove('is-active');
        }
    });

    // Limpar Rascunhos
    if (cleanBtn) {
        cleanBtn.addEventListener('click', async function () {
            if (!confirm('Tem certeza que deseja apagar TODOS os rascunhos importados por este plugin? Esta ação não pode ser desfeita.')) {
                return;
            }

            cleanBtn.disabled = true;
            spinner.classList.add('is-active');

            try {
                const response = await fetch(cleanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': nonce
                    }
                });

                if (!response.ok) {
                    throw new Error('Erro ao limpar rascunhos.');
                }

                const data = await response.json();
                
                showNotice(data.message, 'success');
                
                setTimeout(() => {
                    window.location.reload();
                }, 1500);

            } catch (error) {
                console.error(error);
                showNotice('Ocorreu um erro ao limpar os rascunhos.', 'error');
            } finally {
                cleanBtn.disabled = false;
                spinner.classList.remove('is-active');
            }
        });
    }
});

<?php
/**
 * Template da página de configurações do Feed Engine.
 * 
 * @var string $feedsUrls       URLs dos feeds separados por quebra de linha.
 * @var string $filterKeywords  Palavras-chave separadas por quebra de linha.
 * @var int    $maxItemsPerFeed Limite de itens importados por feed.
 * @var int    $targetCategory  ID da categoria de destino.
 * @var array  $categories      Array de objetos WP_Term (categorias).
 * @var string $lastSync        Data da última sincronização formatada.
 * @var array  $logs            Array contendo os últimos logs de atividade.
     * @var int    $totalImported   Total de posts importados.
 * @var int    $activeFeedsCount Número de feeds ativos.
 * @var string $nextSync        Data/Hora da próxima sincronização.
 * @var string $cronEnabled     Status do monitoramento ('on' ou 'off').
 * @var string $cronInterval    Intervalo do cron.
 */
defined('ABSPATH') || exit;
?>
<style>
    .fe-switch { position: relative; display: inline-block; width: 50px; height: 24px; }
    .fe-switch input { opacity: 0; width: 0; height: 0; }
    .fe-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px; }
    .fe-slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
    input:checked + .fe-slider { background-color: #2271b1; }
    input:checked + .fe-slider:before { transform: translateX(26px); }
</style>
<div class="wrap">
    <h1><?php esc_html_e('Feed Engine Settings', 'feed-engine'); ?></h1>

    <!-- Dashboard Stats -->
    <div style="display: flex; gap: 20px; margin-bottom: 20px; margin-top: 15px;">
        <div style="background: #fff; border: 1px solid #ccd0d4; padding: 15px; border-left: 4px solid #2271b1; border-radius: 4px; flex: 1;">
            <h3 style="margin: 0 0 5px 0; color: #50575e; font-size: 14px;"><?php esc_html_e('Total Importado', 'feed-engine'); ?></h3>
            <p style="margin: 0; font-size: 24px; font-weight: 600; color: #1d2327;"><?php echo esc_html((string)$totalImported); ?></p>
        </div>
        <div style="background: #fff; border: 1px solid #ccd0d4; padding: 15px; border-left: 4px solid #00a32a; border-radius: 4px; flex: 1;">
            <h3 style="margin: 0 0 5px 0; color: #50575e; font-size: 14px;"><?php esc_html_e('Feeds Ativos', 'feed-engine'); ?></h3>
            <p style="margin: 0; font-size: 24px; font-weight: 600; color: #1d2327;"><?php echo esc_html((string)$activeFeedsCount); ?></p>
        </div>
        <div style="background: #fff; border: 1px solid #ccd0d4; padding: 15px; border-left: 4px solid #d63638; border-radius: 4px; flex: 1;">
            <h3 style="margin: 0 0 5px 0; color: #50575e; font-size: 14px;"><?php esc_html_e('Próxima Sincronização', 'feed-engine'); ?></h3>
            <p style="margin: 0; font-size: 16px; font-weight: 600; color: #1d2327; line-height: 1.5;"><?php echo wp_kses_post($nextSync); ?></p>
        </div>
    </div>

    <!-- Container para avisos JS -->
    <div id="feed-engine-notice" class="notice is-dismissible" style="display: none;">
        <p id="feed-engine-notice-text"></p>
    </div>

    <form id="feed-engine-settings-form" method="post" action="">
        <table class="form-table" role="presentation">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="cron_enabled"><?php esc_html_e('Status do Monitoramento', 'feed-engine'); ?></label>
                    </th>
                    <td>
                        <label class="fe-switch">
                            <input type="checkbox" name="cron_enabled" id="cron_enabled" <?php checked($cronEnabled, 'on'); ?>>
                            <span class="fe-slider"></span>
                        </label>
                        <span style="margin-left: 10px; vertical-align: super;">
                            <?php echo $cronEnabled === 'on' ? esc_html__('Habilitado', 'feed-engine') : esc_html__('Desabilitado', 'feed-engine'); ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cron_interval"><?php esc_html_e('Frequência de Verificação', 'feed-engine'); ?></label>
                    </th>
                    <td>
                        <select name="cron_interval" id="cron_interval">
                            <option value="15min" <?php selected($cronInterval, '15min'); ?>><?php esc_html_e('A cada 15 minutos', 'feed-engine'); ?></option>
                            <option value="30min" <?php selected($cronInterval, '30min'); ?>><?php esc_html_e('A cada 30 minutos', 'feed-engine'); ?></option>
                            <option value="hourly" <?php selected($cronInterval, 'hourly'); ?>><?php esc_html_e('A cada 1 hora', 'feed-engine'); ?></option>
                            <option value="12hours" <?php selected($cronInterval, '12hours'); ?>><?php esc_html_e('A cada 12 horas', 'feed-engine'); ?></option>
                            <option value="daily" <?php selected($cronInterval, 'daily'); ?>><?php esc_html_e('Diário', 'feed-engine'); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="feeds_urls"><?php esc_html_e('URLs dos Feeds', 'feed-engine'); ?></label>
                    </th>
                    <td>
                        <textarea name="feeds_urls" id="feeds_urls" rows="10" cols="50" class="large-text code"><?php echo esc_textarea($feedsUrls); ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Insira uma URL por linha. Exemplo: https://exemplo.com/feed', 'feed-engine'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="filter_keywords"><?php esc_html_e('Palavras-chave (Filtro)', 'feed-engine'); ?></label>
                    </th>
                    <td>
                        <textarea name="filter_keywords" id="filter_keywords" rows="5" cols="50" class="large-text code"><?php echo esc_textarea($filterKeywords); ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Insira um termo por linha. Apenas posts contendo esses termos serão importados.', 'feed-engine'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="max_items_per_feed"><?php esc_html_e('Limite por Feed', 'feed-engine'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="max_items_per_feed" id="max_items_per_feed" value="<?php echo esc_attr((string)$maxItemsPerFeed); ?>" class="small-text" min="1" step="1" style="margin-top: 5px; margin-bottom: 5px;">
                        <p class="description">
                            <?php esc_html_e('Número máximo de posts a importar de cada feed por execução.', 'feed-engine'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="target_category"><?php esc_html_e('Categoria de Destino', 'feed-engine'); ?></label>
                    </th>
                    <td>
                        <select name="target_category" id="target_category">
                            <option value="0"><?php esc_html_e('Sem Categoria', 'feed-engine'); ?></option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo esc_attr((string)$category->term_id); ?>" <?php selected($targetCategory, $category->term_id); ?>>
                                    <?php echo esc_html($category->name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">
                            <?php esc_html_e('Todos os rascunhos importados serão associados a esta categoria.', 'feed-engine'); ?>
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>

        <p class="submit" style="display: flex; gap: 10px; align-items: center;">
            <?php submit_button(__('Salvar Alterações', 'feed-engine'), 'primary', 'submit', false); ?>
            <button type="button" id="feed-engine-sync-btn" class="button button-secondary">
                <?php esc_html_e('Sincronizar Agora', 'feed-engine'); ?>
            </button>
            <button type="button" id="feed-engine-clean-btn" class="button button-link-delete" style="color: #d63638;">
                <?php esc_html_e('Limpar Rascunhos Importados', 'feed-engine'); ?>
            </button>
            <span class="spinner" id="feed-engine-spinner"></span>
        </p>
        <p class="description">
            <?php printf(esc_html__('Última sincronização: %s', 'feed-engine'), '<strong><span id="feed-engine-last-sync">' . esc_html($lastSync) . '</span></strong>'); ?>
        </p>
    </form>

    <hr>

    <h2><?php esc_html_e('Histórico de Atividades', 'feed-engine'); ?></h2>
    <div style="background: #fff; border: 1px solid #ccd0d4; padding: 15px; border-radius: 4px; max-height: 400px; overflow-y: auto;">
        <?php if (empty($logs)): ?>
            <p><?php esc_html_e('Nenhum log registrado ainda.', 'feed-engine'); ?></p>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col" style="width: 20%;"><?php esc_html_e('Data/Hora', 'feed-engine'); ?></th>
                        <th scope="col" style="width: 10%;"><?php esc_html_e('Status', 'feed-engine'); ?></th>
                        <th scope="col"><?php esc_html_e('Mensagem', 'feed-engine'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                            $date = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $log['timestamp']);
                            $statusColor = $log['type'] === 'error' ? '#d63638' : '#00a32a';
                            $statusText = $log['type'] === 'error' ? __('Erro', 'feed-engine') : __('Sucesso', 'feed-engine');
                        ?>
                        <tr>
                            <td><?php echo esc_html($date); ?></td>
                            <td style="color: <?php echo esc_attr($statusColor); ?>; font-weight: bold;">
                                <?php echo esc_html($statusText); ?>
                            </td>
                            <td><?php echo esc_html($log['message']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

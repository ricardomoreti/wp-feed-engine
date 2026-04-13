<?php

declare(strict_types=1);

namespace RMSoftware\FeedEngine\Core;

defined('ABSPATH') || exit;

/**
 * Logger Class
 * 
 * Responsável por armazenar e gerenciar o histórico de atividades do plugin.
 */
final class Logger
{
    /**
     * @var string A chave da option no banco de dados.
     */
    private const string OPTION_KEY = 'feed_engine_logs';

    /**
     * @var int O número máximo de logs a serem mantidos.
     */
    private const int MAX_LOGS = 20;

    /**
     * Adiciona um novo log ao histórico.
     *
     * @param string $message A mensagem do log.
     * @param string $type O tipo do log ('success' ou 'error').
     * @return void
     */
    public static function addLog(string $message, string $type = 'success'): void
    {
        $logs = get_option(self::OPTION_KEY, []);
        
        if (!is_array($logs)) {
            $logs = [];
        }

        $newLog = [
            'timestamp' => time(),
            'message'   => sanitize_text_field($message),
            'type'      => in_array($type, ['success', 'error'], true) ? $type : 'success',
        ];

        // Adiciona no início do array
        array_unshift($logs, $newLog);

        // Mantém apenas os últimos MAX_LOGS
        $logs = array_slice($logs, 0, self::MAX_LOGS);

        update_option(self::OPTION_KEY, $logs);
    }

    /**
     * Recupera todos os logs armazenados.
     *
     * @return array<int, array{timestamp: int, message: string, type: string}>
     */
    public static function getLogs(): array
    {
        $logs = get_option(self::OPTION_KEY, []);
        return is_array($logs) ? $logs : [];
    }

    /**
     * Limpa o histórico de logs.
     *
     * @return void
     */
    public static function clearLogs(): void
    {
        delete_option(self::OPTION_KEY);
    }
}

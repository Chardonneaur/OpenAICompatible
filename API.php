<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\OpenAICompatible;

use Piwik\API\Request;
use Piwik\Common;
use Piwik\Option;
use Piwik\Piwik;
use Exception;

/**
 * @method static \Piwik\Plugins\OpenAICompatible\API getInstance()
 */
class API extends \Piwik\Plugin\API
{
    private $logger;

    private const REQUEST_TIMEOUT     = 60;
    private const RATE_LIMIT_REQUESTS = 30;
    private const RATE_LIMIT_WINDOW   = 3600; // 1 hour

    public function __construct(\Piwik\Log\LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function getResponse(int $idSite, string $period, string $date, $messages = []): array
    {
        Piwik::checkUserHasSomeViewAccess();
        $idSite = (int) Common::getRequestVar('idSite');
        Piwik::checkUserHasViewAccess($idSite);
        $messages = $this->parseMessagesParam($messages);
        $this->checkRateLimit($idSite);

        $systemSettings     = new SystemSettings();
        $measurableSettings = new MeasurableSettings($idSite);
        $chatBasePrompt     = $measurableSettings->chatBasePrompt->getValue()
                           ?: $systemSettings->chatBasePrompt->getValue();

        $conversationBase = [[
            'role'    => 'system',
            'name'    => 'AI',
            'content' => $chatBasePrompt,
        ]];

        return $this->fetchModelAi(array_merge($conversationBase, $messages), $idSite);
    }

    public function getInsights(int $idSite, string $period, string $date, $messages = [], $widgetParams = []): array
    {
        Piwik::checkUserHasSomeViewAccess();
        $idSite = (int) Common::getRequestVar('idSite');
        Piwik::checkUserHasViewAccess($idSite);
        $messages     = $this->parseMessagesParam($messages);
        $widgetParams = $this->parseWidgetParams($widgetParams);
        $this->checkRateLimit($idSite);

        $systemSettings     = new SystemSettings();
        $measurableSettings = new MeasurableSettings($idSite);
        $insightBasePrompt  = $measurableSettings->insightBasePrompt->getValue()
                           ?: $systemSettings->insightBasePrompt->getValue();

        $requestParams = $this->buildRequestParams($widgetParams, $idSite, $date, $period);
        $apiMethod     = $this->resolveReportMethod($requestParams['_apiMethod'], $widgetParams);
        unset($requestParams['_apiMethod']);

        if (!preg_match('/^[a-zA-Z0-9]+\.[a-zA-Z0-9]+$/', $apiMethod)) {
            throw new Exception('Invalid API method format');
        }

        $data = Request::processRequest($apiMethod, $requestParams);

        $conversationBase = [[
            'role'    => 'system',
            'name'    => 'AI',
            'content' => "$insightBasePrompt $data",
        ]];

        return $this->fetchModelAi(array_merge($conversationBase, $messages), $idSite);
    }

    public function getStreamingResponse(int $idSite, string $period, string $date, $messages = [], $widgetParams = []): void
    {
        Piwik::checkUserHasSomeViewAccess();
        $idSite = (int) Common::getRequestVar('idSite');
        Piwik::checkUserHasViewAccess($idSite);
        $messages     = $this->parseMessagesParam($messages);
        $widgetParams = $this->parseWidgetParams($widgetParams);
        $this->checkRateLimit($idSite);

        $systemSettings     = new SystemSettings();
        $measurableSettings = new MeasurableSettings($idSite);

        $isInsight = !empty($widgetParams) && (isset($widgetParams['module']) || isset($widgetParams['action']));

        if ($isInsight) {
            $insightBasePrompt = $measurableSettings->insightBasePrompt->getValue()
                              ?: $systemSettings->insightBasePrompt->getValue();
            $requestParams = $this->buildRequestParams($widgetParams, $idSite, $date, $period);
            $apiMethod     = $this->resolveReportMethod($requestParams['_apiMethod'], $widgetParams);
            unset($requestParams['_apiMethod']);

            if (!preg_match('/^[a-zA-Z0-9]+\.[a-zA-Z0-9]+$/', $apiMethod)) {
                throw new Exception('Invalid API method format');
            }

            $data             = Request::processRequest($apiMethod, $requestParams);
            $conversationBase = [[
                'role'    => 'system',
                'name'    => 'AI',
                'content' => "$insightBasePrompt $data",
            ]];
        } else {
            $chatBasePrompt   = $measurableSettings->chatBasePrompt->getValue()
                             ?: $systemSettings->chatBasePrompt->getValue();
            $conversationBase = [[
                'role'    => 'system',
                'name'    => 'AI',
                'content' => $chatBasePrompt,
            ]];
        }

        $this->streamModelAi(array_merge($conversationBase, $messages), $idSite);
    }

    private function checkRateLimit(int $idSite): void
    {
        $userLogin    = Piwik::getCurrentUserLogin();
        $rateLimitKey = 'OpenAICompatible_ratelimit_' . $idSite . '_' . $userLogin;
        $currentTime  = time();
        $rateData     = Option::get($rateLimitKey);

        if ($rateData) {
            $rateData    = json_decode($rateData, true);
            $windowStart  = $rateData['window_start'] ?? 0;
            $requestCount = $rateData['count']        ?? 0;

            if ($currentTime - $windowStart > self::RATE_LIMIT_WINDOW) {
                $rateData = ['window_start' => $currentTime, 'count' => 0];
            }

            if ($rateData['count'] >= self::RATE_LIMIT_REQUESTS) {
                $resetTime = $windowStart + self::RATE_LIMIT_WINDOW - $currentTime;
                throw new Exception("Rate limit exceeded. Please wait {$resetTime} seconds before making another request.");
            }
        } else {
            $rateData = ['window_start' => $currentTime, 'count' => 0];
        }

        $rateData['count']++;
        Option::set($rateLimitKey, json_encode($rateData));
    }

    private function buildRequestParams(array $widgetParams, int $idSite, string $date, string $period): array
    {
        $action           = $widgetParams['action'] ?? '';
        $isEvolutionGraph = in_array($action, ['getEvolutionGraph', 'getEvolutionOverview', 'getRowEvolution'], true);

        if ($isEvolutionGraph) {
            $period = 'day';
            $date   = 'last90';
        }

        $requestParams = [
            'idSite' => $idSite,
            'date'   => $this->sanitizeDate($date),
            'period' => $this->sanitizePeriod($period),
            'format' => 'json',
        ];

        $module = isset($widgetParams['module']) ? preg_replace('/[^a-zA-Z0-9]/', '', $widgetParams['module']) : '';
        $action = preg_replace('/[^a-zA-Z0-9]/', '', $action);
        $requestParams['_apiMethod'] = $module . '.' . $action;

        $supportedParams = [
            'idSubtable'        => 'int',
            'idAlert'           => 'int',
            'idGoal'            => 'int',
            'idDimension'       => 'int',
            'idNote'            => 'int',
            'idExperiment'      => 'int',
            'idCustomReport'    => 'int',
            'idExport'          => 'int',
            'idLogCrash'        => 'int',
            'idFailure'         => 'int',
            'idForm'            => 'int',
            'idFunnel'          => 'int',
            'idHeatmap'         => 'int',
            'idSessionRecording' => 'int',
            'segment'           => 'segment',
            'flat'              => 'bool',
            'expanded'          => 'bool',
            'filter_limit'      => 'int',
            'filter_offset'     => 'int',
        ];

        foreach ($supportedParams as $param => $type) {
            if (isset($widgetParams[$param]) && $widgetParams[$param] !== '') {
                $requestParams[$param] = $this->sanitizeParam($widgetParams[$param], $type);
            }
        }

        return $requestParams;
    }

    private function sanitizeParam($value, string $type)
    {
        switch ($type) {
            case 'int':     return (int) $value;
            case 'bool':    return $value ? 1 : 0;
            case 'segment': return Common::unsanitizeInputValue($value);
            default:        return Common::sanitizeInputValue($value);
        }
    }

    private function sanitizeDate(string $date): string
    {
        if (preg_match('/^(today|yesterday|last\d+|previous\d+|\d{4}-\d{2}-\d{2}(,\d{4}-\d{2}-\d{2})?)$/', $date)) {
            return $date;
        }
        return 'today';
    }

    private function sanitizePeriod(string $period): string
    {
        $allowedPeriods = ['day', 'week', 'month', 'year', 'range'];
        return in_array($period, $allowedPeriods, true) ? $period : 'day';
    }

    private function resolveReportMethod(string $reportId, array $widgetParams = []): string
    {
        $evolutionActions = ['getEvolutionGraph', 'getEvolutionOverview', 'getRowEvolution'];
        $parts = explode('.', $reportId, 2);
        if (count($parts) !== 2) return $reportId;

        $module = $parts[0];
        $action = $parts[1];

        if (in_array($action, $evolutionActions, true)) {
            if (!empty($widgetParams['apiMethod'])) return $widgetParams['apiMethod'];
            if (!empty($widgetParams['method']))    return $widgetParams['method'];
            if ($module === 'CustomReports')         return 'CustomReports.getCustomReport';
            return $module . '.get';
        }

        return $reportId;
    }

    private function isValidApiUrl(?string $url): bool
    {
        if (empty($url)) return false;
        $parsed = parse_url($url);
        return isset($parsed['scheme']) && $parsed['scheme'] === 'https' && isset($parsed['host']);
    }

    private function fetchModelAi(array $conversation, int $idSite): array
    {
        $config               = $this->getAiConfig($idSite);
        $sanitizedConversation = $this->sanitizeConversation($conversation);

        $data    = ['model' => $config['model'], 'messages' => $sanitizedConversation];
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $config['apiKey'],
        ];

        $ch = curl_init($config['host']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, self::REQUEST_TIMEOUT);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $this->logger->info('OpenAICompatible API request to model: ' . $config['model']);

        if ($curlError) {
            $this->logger->error('OpenAICompatible API curl error: ' . $curlError);
            throw new Exception('Connection error: ' . $curlError);
        }
        if (empty($response)) throw new Exception('Empty response from AI API');

        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) throw new Exception('Invalid JSON response from AI API');

        if (isset($result['error'])) {
            $errorMessage = $result['error']['message'] ?? 'Unknown API error';
            $this->logger->warning('OpenAICompatible API error: ' . $errorMessage);
            return ['error' => ['message' => $errorMessage]];
        }

        if ($httpCode !== 200) throw new Exception('AI API returned HTTP ' . $httpCode);

        return $result;
    }

    private function streamModelAi(array $conversation, int $idSite): void
    {
        $config               = $this->getAiConfig($idSite);
        $sanitizedConversation = $this->sanitizeConversation($conversation);

        $data = ['model' => $config['model'], 'messages' => $sanitizedConversation, 'stream' => true];

        while (ob_get_level()) ob_end_clean();
        set_time_limit(0);

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        header('X-Content-Type-Options: nosniff');
        flush();

        $ch = curl_init($config['host']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $config['apiKey'],
            'Content-Type: application/json',
            'Accept: text/event-stream',
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) {
            echo $chunk;
            flush();
            return strlen($chunk);
        });

        curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            echo 'data: ' . json_encode(['error' => ['message' => $error]]) . "\n\n";
            flush();
        }

        echo "data: [DONE]\n\n";
        flush();
    }

    private function getAiConfig(int $idSite): array
    {
        $systemSettings     = new SystemSettings();
        $measurableSettings = new MeasurableSettings($idSite);

        // Resolve provider (measurable overrides system)
        $provider = $measurableSettings->provider->getValue() ?: $systemSettings->provider->getValue();
        if (empty($provider)) {
            $provider = Config::PROVIDER_OPENAI;
        }

        // Resolve host: custom host field takes precedence, then provider default
        $customHost = $measurableSettings->customHost->getValue() ?: $systemSettings->customHost->getValue();
        $host       = !empty($customHost) ? $customHost : Config::getProviderHost($provider);

        // Resolve API key
        $apiKey = $measurableSettings->apiKey->getValue() ?: $systemSettings->apiKey->getValue();

        // Resolve model (measurable overrides system)
        $model = $measurableSettings->model->getValue() ?: $systemSettings->model->getValue();

        if (empty($host))   throw new Exception('AI host is not configured');
        if (empty($apiKey) && $provider === Config::PROVIDER_OPENAI) {
            throw new Exception('AI API key is not configured');
        }
        if (empty($model))  throw new Exception('AI model is not configured');
        if (!$this->isValidApiUrl($host)) throw new Exception('Invalid API host URL — HTTPS required');

        return ['host' => $host, 'apiKey' => (string) $apiKey, 'model' => $model];
    }

    private function parseMessagesParam($messages): array
    {
        if (isset($_POST['messages']) && !empty($_POST['messages'])) {
            $postMessages = $_POST['messages'];
            if (is_string($postMessages)) {
                $decoded = json_decode($postMessages, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
            } elseif (is_array($postMessages)) {
                return $postMessages;
            }
        }

        if (empty($messages) || !is_array($messages)) {
            $postMessages = Common::getRequestVar('messages', '', 'string', $_POST);
            if (!empty($postMessages)) {
                if (is_string($postMessages)) {
                    $decoded = json_decode($postMessages, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
                } elseif (is_array($postMessages)) {
                    return $postMessages;
                }
            }
        }

        if (is_string($messages)) {
            $decoded = json_decode($messages, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
            return [];
        }

        return is_array($messages) ? $messages : [];
    }

    private function parseWidgetParams($widgetParams): array
    {
        if (isset($_POST['widgetParams']) && !empty($_POST['widgetParams'])) {
            $postParams = $_POST['widgetParams'];
            if (is_string($postParams)) {
                $decoded = json_decode($postParams, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
            } elseif (is_array($postParams)) {
                return $postParams;
            }
        }

        if (empty($widgetParams) || !is_array($widgetParams)) {
            $postParams = Common::getRequestVar('widgetParams', '', 'string', $_POST);
            if (!empty($postParams)) {
                if (is_string($postParams)) {
                    $decoded = json_decode($postParams, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
                } elseif (is_array($postParams)) {
                    return $postParams;
                }
            }
        }

        if (is_string($widgetParams)) {
            $decoded = json_decode($widgetParams, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
            return [];
        }

        return is_array($widgetParams) ? $widgetParams : [];
    }

    private function sanitizeConversation(array $conversation): array
    {
        $sanitized    = [];
        $allowedRoles = ['system', 'user', 'assistant'];

        foreach ($conversation as $message) {
            if (!is_array($message)) continue;

            $role = $message['role'] ?? '';
            if (!in_array($role, $allowedRoles, true)) continue;

            $sanitizedMessage = [
                'role'    => $role,
                'content' => (string) ($message['content'] ?? ''),
            ];

            if (isset($message['name']) && preg_match('/^[a-zA-Z0-9_-]+$/', $message['name'])) {
                $sanitizedMessage['name'] = $message['name'];
            }

            $sanitized[] = $sanitizedMessage;
        }

        return $sanitized;
    }
}

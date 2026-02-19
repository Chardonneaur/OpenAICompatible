<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\OpenAICompatible;

use Piwik\Common;
use Piwik\Piwik;

class Controller extends \Piwik\Plugin\Controller
{
    public function index()
    {
        Piwik::checkUserHasSomeViewAccess();

        $idSite             = Common::getRequestVar('idSite');
        $systemSettings     = new SystemSettings();
        $measurableSettings = new MeasurableSettings($idSite);

        $provider   = $measurableSettings->provider->getValue() ?: $systemSettings->provider->getValue();
        $apiKey     = $measurableSettings->apiKey->getValue()   ?: $systemSettings->apiKey->getValue();
        $customHost = $measurableSettings->customHost->getValue() ?: $systemSettings->customHost->getValue();

        $isCustomProvider = $provider === Config::PROVIDER_CUSTOM;
        $isConfigured     = !empty($provider)
                         && (!$isCustomProvider || !empty($customHost))
                         && ($provider !== Config::PROVIDER_OPENAI || !empty($apiKey));

        $providerLabels = Config::getProviders();
        $providerLabel  = $providerLabels[$provider] ?? 'AI';
        $aiColor        = $this->getProviderColor($provider);

        return $this->renderTemplate('index', [
            'is_configured'  => $isConfigured,
            'provider_label' => $providerLabel,
            'ai_color'       => $aiColor,
        ]);
    }

    private function getProviderColor(string $provider): string
    {
        return match ($provider) {
            Config::PROVIDER_QWEN     => '#5e35b1',
            Config::PROVIDER_DEEPSEEK => '#4D6BFE',
            default                   => '#00A67E',
        };
    }
}

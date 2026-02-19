<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\OpenAICompatible;

class OpenAICompatible extends \Piwik\Plugin
{
    public function registerEvents()
    {
        return array(
            'AssetManager.getJavaScriptFiles'          => 'getJavaScriptFiles',
            'AssetManager.getStylesheetFiles'          => 'getStylesheetFiles',
            'Translate.getClientSideTranslationKeys'   => 'getClientSideTranslationKeys',
        );
    }

    public function getClientSideTranslationKeys(&$translationKeys)
    {
        $translationKeys[] = 'OpenAICompatible_Insights';
        $translationKeys[] = 'OpenAICompatible_Loading';
        $translationKeys[] = 'OpenAICompatible_Submit';
        $translationKeys[] = 'OpenAICompatible_You';
        $translationKeys[] = 'OpenAICompatible_AI';
        $translationKeys[] = 'OpenAICompatible_ErrorMessage';
        $translationKeys[] = 'OpenAICompatible_MessagePlaceholder';
        $translationKeys[] = 'OpenAICompatible_AskQuestion';
        $translationKeys[] = 'OpenAICompatible_InvalidResponse';
        $translationKeys[] = 'OpenAICompatible_AnErrorOccurred';
        $translationKeys[] = 'OpenAICompatible_NoResponseBody';
        $translationKeys[] = 'OpenAICompatible_WaitingForResponse';
    }

    public function getJavaScriptFiles(&$files)
    {
        if ($this->pluginIsConfigured()) {
            $files[] = "plugins/OpenAICompatible/assets/js/app.js";
        }
    }

    public function getStylesheetFiles(&$files)
    {
        if ($this->pluginIsConfigured()) {
            $files[] = "plugins/OpenAICompatible/assets/css/app.css";
        }
    }

    private function pluginIsConfigured(): bool
    {
        try {
            $settings = new SystemSettings();

            if (!isset($settings->provider) || $settings->provider === null) {
                return false;
            }

            $provider = $settings->provider->getValue();
            if (empty($provider)) {
                return false;
            }

            // Custom provider requires an explicit host
            if ($provider === Config::PROVIDER_CUSTOM) {
                $customHost = $settings->customHost->getValue();
                if (empty($customHost)) {
                    return false;
                }
            }

            // OpenAI requires an API key; other providers may not
            if ($provider === Config::PROVIDER_OPENAI) {
                $apiKey = $settings->apiKey->getValue();
                if (empty($apiKey)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

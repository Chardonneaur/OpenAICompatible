<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\OpenAICompatible;

class Config
{
    public const DEFAULT_HOST  = 'https://api.openai.com/v1/chat/completions';
    public const DEFAULT_MODEL = 'gpt-4o';

    public const PROVIDER_OPENAI   = 'openai';
    public const PROVIDER_QWEN     = 'qwen';
    public const PROVIDER_DEEPSEEK = 'deepseek';
    public const PROVIDER_CUSTOM   = 'custom';

    public static function getProviders(): array
    {
        return [
            self::PROVIDER_OPENAI   => 'OpenAI (api.openai.com)',
            self::PROVIDER_QWEN     => 'Qwen / Tongyi — Alibaba (dashscope.aliyuncs.com)',
            self::PROVIDER_DEEPSEEK => 'DeepSeek (api.deepseek.com)',
            self::PROVIDER_CUSTOM   => 'Custom (any OpenAI-compatible endpoint)',
        ];
    }

    public static function getProviderHost(string $provider): string
    {
        return match ($provider) {
            self::PROVIDER_QWEN     => 'https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions',
            self::PROVIDER_DEEPSEEK => 'https://api.deepseek.com/chat/completions',
            default                 => self::DEFAULT_HOST,
        };
    }

    public static function getAvailableModels(?string $provider = null): array
    {
        return match ($provider) {
            self::PROVIDER_QWEN => [
                'qwen-plus'           => 'Qwen Plus',
                'qwen-plus-latest'    => 'Qwen Plus (Latest)',
                'qwen-turbo'          => 'Qwen Turbo',
                'qwen-turbo-latest'   => 'Qwen Turbo (Latest)',
                'qwen-max'            => 'Qwen Max',
                'qwen-max-latest'     => 'Qwen Max (Latest)',
                'qwen-long'           => 'Qwen Long',
                'qwen2.5-72b-instruct' => 'Qwen2.5 72B Instruct',
                'qwen2.5-7b-instruct'  => 'Qwen2.5 7B Instruct',
            ],
            self::PROVIDER_DEEPSEEK => [
                'deepseek-chat'       => 'DeepSeek Chat (V3)',
                'deepseek-reasoner'   => 'DeepSeek Reasoner (R1)',
            ],
            default => [
                // GPT-4.1 Series
                'gpt-4.1'            => 'GPT 4.1',
                'gpt-4.1-mini'       => 'GPT 4.1 Mini',
                'gpt-4.1-nano'       => 'GPT 4.1 Nano',
                // GPT-4o Series
                'gpt-4o'             => 'GPT 4o',
                'gpt-4o-mini'        => 'GPT 4o Mini',
                'chatgpt-4o-latest'  => 'GPT 4o (Latest)',
                // o-Series
                'o1'                 => 'o1',
                'o1-mini'            => 'o1 Mini',
                'o3'                 => 'o3',
                'o3-mini'            => 'o3 Mini',
                // Legacy
                'gpt-4'              => 'GPT 4',
                'gpt-4-turbo'        => 'GPT 4 Turbo',
                'gpt-3.5-turbo'      => 'GPT 3.5 Turbo',
            ],
        };
    }
}

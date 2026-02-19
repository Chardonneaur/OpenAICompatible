# OpenAICompatible

AI chat assistant and report insights for Matomo, supporting OpenAI, Qwen (Tongyi), DeepSeek, and any OpenAI-compatible API.

> **Warning**
>
> This plugin is experimental and was coded using [Claude Code](https://claude.ai).
> It is provided without any warranty regarding quality, stability, or performance.
> This is a community project and is not officially supported by Matomo.

## Description

OpenAICompatible brings AI-powered analytics assistance directly into Matomo. It is a fork of the [openmost/ChatGPT](https://github.com/openmost/ChatGPT) plugin, adapted to support multiple AI providers — including those using the OpenAI-compatible API format such as **Qwen (Tongyi / Alibaba)** and **DeepSeek**, as requested in [matomo-org/matomo#23796](https://github.com/matomo-org/matomo/issues/23796).

### Features

- 💬 **Chat page** — Full conversational interface accessible from the top menu ("AI Assistant")
- ✨ **Report Insights** — Magic-wand button on every Matomo report widget for instant AI-generated insights
- 🌊 **Streaming responses** — Real-time token-by-token streaming with automatic fallback
- 🔄 **Multi-turn conversation** — Full conversation history maintained across messages
- 📝 **Markdown rendering** — Rich formatted responses with XSS sanitization
- 🔒 **Rate limiting** — 30 requests per hour per user/site
- 🏢 **Per-site overrides** — Provider, model, API key, and prompts configurable per Matomo site

### Supported Providers

| Provider | Endpoint auto-configured | Example models |
|---|---|---|
| **OpenAI** | `api.openai.com` | `gpt-4o`, `gpt-4.1`, `o3` |
| **Qwen (Tongyi / Alibaba)** | `dashscope.aliyuncs.com` | `qwen-plus`, `qwen-max`, `qwen-turbo` |
| **DeepSeek** | `api.deepseek.com` | `deepseek-chat`, `deepseek-reasoner` |
| **Custom** | Your own URL | Any OpenAI-compatible model |

## Requirements

- Matomo >= 5.0.0
- PHP >= 8.1
- cURL extension enabled

## Installation

### Manual Installation
1. Download the latest release from GitHub
2. Extract to your `matomo/plugins/` directory as `OpenAICompatible`
3. Activate the plugin in **Administration → Plugins**

## Configuration

Go to **Administration → General Settings → OpenAICompatible** and configure:

1. **AI Provider** — Select OpenAI, Qwen, DeepSeek, or Custom
2. **Custom API Endpoint** — Only required when using the "Custom" provider
3. **API Key** — Your provider's API key
4. **Model** — Enter the model name (e.g. `qwen-plus`, `deepseek-chat`, `gpt-4o`)
5. **Chat base prompt** — System prompt for the chat feature
6. **Insight base prompt** — System prompt for report insights

Per-site overrides are available under each site's **Measurable Settings**.

## Credits

Based on [openmost/ChatGPT](https://github.com/openmost/ChatGPT) by Openmost, adapted for multi-provider support using [Claude Code](https://claude.ai).

## License

GPL v3+. See [LICENSE](LICENSE) for details.

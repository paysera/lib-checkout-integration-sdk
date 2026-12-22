<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Http\Plugin;

class FormUrlencodedApiClientBodyFormatter implements ApiClientBodyFormatterInterface
{
    use MediaTypeParserTrait;

    private ?SensitiveParameterRedactor $redactor = null;

    /**
     * @param string[] $sensitiveParameters
     */
    public function formatBody(string $body, array $sensitiveParameters, string $replacement): string
    {
        if ($body === '') {
            return '';
        }

        parse_str($body, $params);

        return http_build_query($this->redactor()->redact($params, $sensitiveParameters, $replacement));
    }

    public function canFormatBody(string $contentType): bool
    {
        return $this->parseMediaType($contentType) === 'application/x-www-form-urlencoded';
    }

    private function redactor(): SensitiveParameterRedactor
    {
        return $this->redactor ??= new SensitiveParameterRedactor();
    }
}

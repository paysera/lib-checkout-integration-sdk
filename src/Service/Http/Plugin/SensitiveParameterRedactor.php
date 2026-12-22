<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Http\Plugin;

class SensitiveParameterRedactor
{
    /**
     * @template TKey of array-key
     * @param array<TKey, mixed> $data
     * @param string[] $sensitiveParameters
     * @return array<TKey, mixed>
     */
    public function redact(array $data, array $sensitiveParameters, string $replacement): array
    {
        foreach ($data as $key => &$value) {
            if (in_array($key, $sensitiveParameters, true)) {
                $value = $replacement;
                continue;
            }

            if (is_array($value)) {
                $value = $this->redact($value, $sensitiveParameters, $replacement);
            }
        }
        unset($value);

        return $data;
    }
}

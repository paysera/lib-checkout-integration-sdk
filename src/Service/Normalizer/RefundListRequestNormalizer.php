<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Normalizer;

use Paysera\CheckoutSdk\Entity\RefundListRequest;

class RefundListRequestNormalizer
{
    /**
     * @return array<string, string>
     */
    public function normalize(RefundListRequest $request): array
    {
        $queryData = [];

        $parameters = [
            'size' => $request->getSize() !== null ? (string) $request->getSize() : null,
            'after' => $request->getAfter(),
            'before' => $request->getBefore(),
            'order_by' => $request->getOrderBy(),
            'order_direction' => $request->getOrderDirection(),
            'include_total_count' => $request->getIncludeTotalCount() !== null
                ? ($request->getIncludeTotalCount() ? 'true' : 'false')
                : null,
        ];

        foreach ($parameters as $parameter => $value) {
            if ($value !== null) {
                $queryData[$parameter] = $value;
            }
        }

        return $queryData;
    }
}

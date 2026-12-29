<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Http\Plugin;

use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Throwable;

class AllowlistedContextLogger extends AbstractLogger
{
    private const ALLOWED_KEYS = ['uid', 'milliseconds'];

    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function info($message, array $context = []): void
    {
        $this->logger->info($message, $this->filterContext($context));
    }

    public function error($message, array $context = []): void
    {
        $this->logger->error($message, $this->filterContext($context));
    }

    public function log($level, $message, array $context = []): void
    {
        $this->logger->log($level, $message, $this->filterContext($context));
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, scalar|null>
     */
    private function filterContext(array $context): array
    {
        $filteredContext = array_filter(
            array_intersect_key($context, array_flip(self::ALLOWED_KEYS)),
            static fn ($value): bool => $value === null || is_scalar($value)
        );

        $exception = $context['exception'] ?? null;
        if ($exception instanceof Throwable) {
            $filteredContext['exception_class'] = get_class($exception);
            $filteredContext['exception_code'] = $exception->getCode();
        }

        return $filteredContext;
    }
}

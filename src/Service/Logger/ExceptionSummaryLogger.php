<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Service\Logger;

use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Throwable;

class ExceptionSummaryLogger extends AbstractLogger
{
    private const EXCEPTION_KEY = 'exception';

    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function info($message, array $context = []): void
    {
        $this->logger->info($message, $this->summarizeException($context));
    }

    public function warning($message, array $context = []): void
    {
        $this->logger->warning($message, $this->summarizeException($context));
    }

    public function error($message, array $context = []): void
    {
        $this->logger->error($message, $this->summarizeException($context));
    }

    public function log($level, $message, array $context = []): void
    {
        $this->logger->log($level, $message, $this->summarizeException($context));
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function summarizeException(array $context): array
    {
        $exception = $context[self::EXCEPTION_KEY] ?? null;

        if (!$exception instanceof Throwable) {
            return $context;
        }

        unset($context[self::EXCEPTION_KEY]);

        $context['exception_class'] = get_class($exception);
        $context['exception_message'] = $exception->getMessage();
        $context['exception_code'] = $exception->getCode();

        $previousExceptions = $this->summarizePreviousExceptions($exception);

        if ($previousExceptions !== []) {
            $context['exception_previous'] = $previousExceptions;
        }

        return $context;
    }

    /**
     * @return list<array{class: class-string, message: string, code: int|string}>
     */
    private function summarizePreviousExceptions(Throwable $exception): array
    {
        $summaries = [];
        $previousException = $exception->getPrevious();

        while ($previousException !== null) {
            $summaries[] = [
                'class' => get_class($previousException),
                'message' => $previousException->getMessage(),
                'code' => $previousException->getCode(),
            ];
            $previousException = $previousException->getPrevious();
        }

        return $summaries;
    }
}

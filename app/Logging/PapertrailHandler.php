<?php

namespace App\Logging;

use Illuminate\Support\Facades\Http;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Throwable;

class PapertrailHandler extends AbstractProcessingHandler
{
    public function __construct(
        protected ?string $url = null,
        #[\SensitiveParameter] protected ?string $token = null,
        int|string|Level $level = Level::Error,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        try {
            if (blank($this->url) || blank($this->token)) {
                return;
            }

            $event = [
                'timestamp' => $record->datetime->format(DATE_ATOM),
                'channel' => $record->channel,
                'level' => strtolower($record->level->getName()),
                'message' => (string) $record->message,
                'context' => $this->normalize($record->context, ['exception']),
                'extra' => $this->normalize($record->extra),
            ];

            if (($record->context['exception'] ?? null) instanceof Throwable) {
                $event['exception'] = $this->exception($record->context['exception']);
            }

            Http::withToken($this->token)
                ->acceptJson()
                ->timeout(2)
                ->connectTimeout(1)
                ->post($this->url, ['events' => [$event]]);
        } catch (Throwable) {
            // Never let log shipping break the application.
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function exception(Throwable $e, int $depth = 0): array
    {
        $frames = [];

        foreach ($e->getTrace() as $index => $frame) {
            $file = isset($frame['file']) ? str_replace('\\', '/', $frame['file']) : null;
            $call = isset($frame['class'], $frame['function'])
                ? $frame['class'].($frame['type'] ?? '::').$frame['function'].'()'
                : (isset($frame['function']) ? $frame['function'].'()' : '');

            $frames[] = [
                'index' => $index,
                'file' => $file,
                'line' => $frame['line'] ?? null,
                'call' => $call,
                'vendor' => $file !== null && (str_contains($file, '/vendor/') || str_starts_with($file, 'vendor/')),
            ];
        }

        $previous = [];

        if ($depth < 10 && $e->getPrevious() instanceof Throwable) {
            $previous[] = $this->exception($e->getPrevious(), $depth + 1);
        }

        return [
            'class' => $e::class,
            'message' => $e->getMessage(),
            'file' => str_replace('\\', '/', $e->getFile()),
            'line' => $e->getLine(),
            'frames' => $frames,
            'previous' => $previous,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $except
     * @return array<string, mixed>
     */
    protected function normalize(array $data, array $except = []): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (in_array($key, $except, true)) {
                continue;
            }

            $result[$key] = $this->normalizeValue($value);
        }

        return $result;
    }

    protected function normalizeValue(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 10) {
            return null;
        }

        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $result[$key] = $this->normalizeValue($item, $depth + 1);
            }

            return $result;
        }

        if ($value instanceof Throwable) {
            return $this->exception($value, $depth);
        }

        if ($value instanceof \JsonSerializable) {
            return $this->normalizeValue($value->jsonSerialize(), $depth + 1);
        }

        if ($value instanceof \Stringable) {
            return (string) $value;
        }

        if (is_object($value)) {
            return ['class' => $value::class];
        }

        if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
            return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }

        if (is_float($value) && (is_nan($value) || is_infinite($value))) {
            return (string) $value;
        }

        return $value;
    }
}

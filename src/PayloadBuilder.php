<?php

namespace Concept7\StatamicDataLayerConnector;

use Statamic\Contracts\Forms\Submission;
use Statamic\Forms\SubmissionMentions;

class PayloadBuilder
{
    /**
     * Build the dataLayer event for one DataLayer connection.
     *
     * Each payload row resolves its mentions against the submission, is cast to a number or
     * hashed when the row asks for it, and is written under its key. Dotted keys become
     * nested objects. The event name is written last, so no row can overwrite it.
     *
     * @param  array{event: string, payload?: list<array{key: string, value?: ?string, type?: string, hash?: bool}>}  $connection
     * @return array<string, string|int|float|array<string, string|int|float>>
     */
    public static function build(Submission $submission, array $connection): array
    {
        $payload = [];

        foreach (data_get($connection, 'payload', []) as $row) {
            $value = SubmissionMentions::replace($submission, (string) data_get($row, 'value'));

            if (data_get($row, 'type') === 'number') {
                if (! is_numeric($value)) {
                    continue;
                }

                $value = +$value;
            }

            if (data_get($row, 'hash') && filled($value)) {
                $value = hash('sha256', strtolower(trim((string) $value)));
            }

            data_set($payload, (string) data_get($row, 'key'), $value);
        }

        $payload['event'] = (string) data_get($connection, 'event');

        return $payload;
    }
}

<?php

namespace App\Services\Identification;

use Illuminate\Http\Client\Factory;
use UnexpectedValueException;

/** Talks to the Python service in server/identifier. */
class HttpInsectIdentifier implements InsectIdentifier
{
    public function __construct(
        private Factory $http,
        private string $url,
        private string $token,
        private int $timeout,
    ) {}

    public function identify(string $photo): array
    {
        $response = $this->http
            ->baseUrl($this->url)
            ->withHeader('X-Identifier-Token', $this->token)
            ->acceptJson()
            ->timeout($this->timeout)
            ->attach('image', $photo, 'photo')
            ->post('/identify');

        if ($response->status() === 422) {
            throw new UnreadablePhotoException('The identifier could not read the photo.');
        }

        $predictions = $response->throw()->json('predictions');

        if (! is_array($predictions)) {
            throw new UnexpectedValueException('The identifier returned no predictions list.');
        }

        return collect($predictions)
            ->map(fn (array $item) => new Prediction($item['label'], (float) $item['confidence']))
            ->sortByDesc('confidence')
            ->values()
            ->all();
    }
}

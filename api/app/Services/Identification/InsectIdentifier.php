<?php

namespace App\Services\Identification;

interface InsectIdentifier
{
    /**
     * @param  string  $photo  Raw image bytes
     * @return list<Prediction> Most confident first
     *
     * @throws UnreadablePhotoException
     */
    public function identify(string $photo): array;
}

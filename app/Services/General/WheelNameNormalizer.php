<?php

namespace App\Services\General;

use Illuminate\Support\Str;

class WheelNameNormalizer
{
    /** @param array<int, string> $names */
    public static function contains(array $names, string $candidate): bool
    {
        $candidateKey = Str::lower(Str::squish($candidate));

        foreach ($names as $name) {
            if (Str::lower(Str::squish($name)) === $candidateKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $names
     * @return list<mixed>
     */
    public static function normalize(array $names): array
    {
        $uniqueNames = [];
        $seen = [];

        foreach ($names as $name) {
            if ($name === null) {
                continue;
            }

            if (! is_string($name)) {
                $uniqueNames[] = $name;

                continue;
            }

            $cleanName = Str::squish($name);

            if ($cleanName === '') {
                continue;
            }

            $key = Str::lower($cleanName);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $uniqueNames[] = $cleanName;
        }

        return $uniqueNames;
    }
}

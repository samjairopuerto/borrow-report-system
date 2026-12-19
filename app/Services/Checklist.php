<?php

namespace App\Services;

use App\Models\Item;

/** Condition checks recorded at handover and again at return. */
class Checklist
{
    /** @return array<string, string> key => label */
    public static function for(Item $item): array
    {
        $checks = ['intact' => 'Body / screen / connectors intact', 'works' => 'Powers on / works as expected'];

        foreach ($item->accessories ?? [] as $accessory) {
            $checks['acc:'.$accessory] = "Included: {$accessory}";
        }

        return $checks;
    }

    /**
     * @param  array<string, string>  $labels
     * @param  list<string>  $ticked
     * @return list<array{key: string, label: string, ok: bool}>
     */
    public static function record(array $labels, array $ticked): array
    {
        return collect($labels)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'ok' => in_array($key, $ticked, true)])
            ->values()->all();
    }
}

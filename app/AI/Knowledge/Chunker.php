<?php

namespace App\AI\Knowledge;

/** تقسیم متن به قطعه‌های هم‌پوشان با حفظ مرز پاراگراف/جمله */
class Chunker
{
    /** @return string[] */
    public function chunk(string $text, ?int $size = null, ?int $overlap = null): array
    {
        $size ??= (int) config('idehban-ai.knowledge.chunk_size', 900);
        $overlap ??= (int) config('idehban-ai.knowledge.chunk_overlap', 150);
        $text = trim($text);
        if ($text === '') {
            return [];
        }
        if (mb_strlen($text) <= $size) {
            return [$text];
        }

        // واحدها: پاراگراف‌ها؛ پاراگراف بلند → جمله‌ها
        $units = [];
        foreach (preg_split("/\n\s*\n/u", $text) as $para) {
            $para = trim($para);
            if ($para === '') {
                continue;
            }
            if (mb_strlen($para) <= $size) {
                $units[] = $para;

                continue;
            }
            foreach (preg_split('/(?<=[\.\!\?؟!۔])\s+/u', $para) as $sentence) {
                $sentence = trim($sentence);
                while (mb_strlen($sentence) > $size) {
                    $units[] = mb_substr($sentence, 0, $size);
                    $sentence = mb_substr($sentence, $size - $overlap);
                }
                if ($sentence !== '') {
                    $units[] = $sentence;
                }
            }
        }

        $chunks = [];
        $current = '';
        foreach ($units as $unit) {
            if ($current !== '' && mb_strlen($current) + mb_strlen($unit) + 1 > $size) {
                $chunks[] = $current;
                $tail = mb_substr($current, -$overlap);
                $current = ($overlap > 0 ? $tail."\n" : '').$unit;
            } else {
                $current = $current === '' ? $unit : $current."\n".$unit;
            }
        }
        if (trim($current) !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }
}

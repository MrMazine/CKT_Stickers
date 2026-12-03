<?php

namespace App\Services;

class BoxEntryParser
{
    /**
     * Parse lines from a sticker details block into structured box_entries rows
     * when the text looks like an itemized list (e.g. numbered names or multiple lines).
     */
    public function parseFromDetails(?string $details): array
    {
        $details = trim((string) $details);
        if ($details === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $details);
        $lines = array_values(array_filter(array_map('trim', $lines)));

        // Only auto-index lines that look like a list (numbered, dashed, or 2+ lines without bullet separators)
        $isNumbered = count($lines) >= 1 && preg_match('/^(\d+[\.\-\)\s]+|[-•*]\s+)/u', $lines[0]);
        if (!$isNumbered && count($lines) < 2) {
            return [];
        }

        $entries = [];
        foreach ($lines as $idx => $line) {
            // Strip leading numbering like "1. " or "01 - "
            $clean = preg_replace('/^\s*(?:\d+[\.\-\)\/]+\s*|[-•*]\s*)/u', '', $line);
            $clean = preg_replace('/^(?:السيد|السيدة|الأستاذ|الأستاذة)\s*[:：]?\s*/u', '', trim($clean));
            if ($clean === '') {
                continue;
            }

            $entryDate = null;
            if (preg_match('/\((\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}|\d{4})\)/u', $clean, $m)) {
                $entryDate = $m[1];
                $clean = trim(str_replace($m[0], '', $clean));
            }

            $referenceNo = null;
            if (preg_match('/\[([^\]]+)\]/u', $clean, $m)) {
                $referenceNo = trim($m[1]);
                $clean = trim(str_replace($m[0], '', $clean));
            }

            $grade = null;
            if (preg_match('/\s+[-–—|]\s+/u', $clean)) {
                $parts = preg_split('/\s+[-–—|]\s+/u', $clean, 2);
                $fullName = trim($parts[0]);
                $grade = trim($parts[1] ?? '');
            } elseif (preg_match('/\(([^)]+)\)\s*$/u', $clean, $m)) {
                $grade = trim($m[1]);
                $fullName = trim(str_replace($m[0], '', $clean));
            } else {
                $fullName = $clean;
            }

            if (mb_strlen($fullName) < 2) {
                continue;
            }

            $entries[] = [
                'full_name' => mb_substr($fullName, 0, 180),
                'reference_no' => $referenceNo ? mb_substr($referenceNo, 0, 75) : null,
                'grade_or_subject' => $grade ? mb_substr($grade, 0, 180) : null,
                'entry_date' => $entryDate,
                'sort_order' => $idx + 1,
            ];
        }

        return $entries;
    }
}

<?php

namespace App\Support;

use App\Models\Property;
use App\Models\PropertyIssue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PropertyIssueScanner
{
    public const CRITICAL = PropertyIssue::SEVERITY_CRITICAL;
    public const WARNING = PropertyIssue::SEVERITY_WARNING;

    /**
     * @return array<int, array{code:string,severity:string,title:string,message:string,meta:array}>
     */
    public function issuesFor(Property $property): array
    {
        $property->loadMissing('images');
        $images = $property->images;
        $imagesCount = $images->count();
        $desc = trim((string) ($property->description ?? ''));
        $descLen = mb_strlen($desc);
        $amenities = is_array($property->amenities) ? array_values(array_filter($property->amenities, fn ($v) => trim((string) $v) !== '')) : [];

        $issues = [];

        if ($desc === '') {
            $issues[] = $this->issue('missing_description', self::CRITICAL, 'Нет описания', 'У объекта не заполнено описание.');
        } elseif ($descLen < 120) {
            $issues[] = $this->issue('short_description', self::WARNING, 'Короткое описание', "Описание слишком короткое ({$descLen} симв.). Рекомендуется минимум 120.", ['length' => $descLen, 'min' => 120]);
        }

        if ($imagesCount === 0) {
            $issues[] = $this->issue('missing_images', self::CRITICAL, 'Нет фотографий', 'У объекта нет ни одной фотографии.');
        } elseif ($imagesCount < 3) {
            $issues[] = $this->issue('few_images', self::WARNING, 'Мало фотографий', "Загружено только {$imagesCount} фото. Рекомендуется минимум 3.", ['count' => $imagesCount, 'min' => 3]);
        }

        if (count($amenities) === 0) {
            $issues[] = $this->issue('missing_amenities', self::CRITICAL, 'Нет удобств', 'У объекта не заполнены удобства.');
        }

        if (trim((string) ($property->address ?? '')) === '') {
            $issues[] = $this->issue('missing_address', self::WARNING, 'Нет адреса', 'У объекта не заполнен адрес.');
        }

        if ((string) $property->status === 'Скрыт') {
            $issues[] = $this->issue('hidden', self::WARNING, 'Объект скрыт', 'Объект скрыт и не показывается на сайте.');
        }

        if ((string) $property->status === 'Продан') {
            $issues[] = $this->issue('sold', self::WARNING, 'Объект продан', 'Объект отмечен как проданный и не показывается на сайте.');
        }

        return $issues;
    }

    /**
     * @return array{properties:int,found:int,created:int,updated:int,resolved:int}
     */
    public function scanAll(): array
    {
        $now = now();
        $stats = ['properties' => 0, 'found' => 0, 'created' => 0, 'updated' => 0, 'resolved' => 0];

        Property::query()->with('images:id,property_id')->orderBy('id')->chunkById(100, function (Collection $properties) use ($now, &$stats) {
            foreach ($properties as $property) {
                $result = $this->scanProperty($property, $now);
                $stats['properties']++;
                $stats['found'] += $result['found'];
                $stats['created'] += $result['created'];
                $stats['updated'] += $result['updated'];
                $stats['resolved'] += $result['resolved'];
            }
        });

        return $stats;
    }

    /**
     * @return array{found:int,created:int,updated:int,resolved:int}
     */
    public function scanProperty(Property $property, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $issues = $this->issuesFor($property);
        $codes = array_column($issues, 'code');

        $created = 0;
        $updated = 0;

        foreach ($issues as $issue) {
            $existing = PropertyIssue::query()->where('property_id', $property->id)->where('code', $issue['code'])->first();
            $payload = [
                'severity' => $issue['severity'],
                'title' => $issue['title'],
                'message' => $issue['message'],
                'meta' => $issue['meta'],
                'last_seen_at' => $now,
            ];

            if ($existing) {
                $existing->fill($payload);
                if ($existing->isDirty()) {
                    $existing->save();
                    $updated++;
                } else {
                    $existing->forceFill(['last_seen_at' => $now])->saveQuietly();
                }
            } else {
                PropertyIssue::query()->create(array_merge($payload, [
                    'property_id' => $property->id,
                    'code' => $issue['code'],
                    'is_hide' => false,
                ]));
                $created++;
            }
        }

        $resolvedQuery = PropertyIssue::query()->where('property_id', $property->id);
        if (! empty($codes)) {
            $resolvedQuery->whereNotIn('code', $codes);
        }
        $resolved = $resolvedQuery->delete();

        return [
            'found' => count($issues),
            'created' => $created,
            'updated' => $updated,
            'resolved' => (int) $resolved,
        ];
    }

    /**
     * @return array{code:string,severity:string,title:string,message:string,meta:array}
     */
    private function issue(string $code, string $severity, string $title, string $message, array $meta = []): array
    {
        return compact('code', 'severity', 'title', 'message', 'meta');
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Event\Services;

use App\Models\User;
use App\Modules\Event\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PhotoboothStudio
{
    private const ART = ['logo', 'sponsor', 'background'];

    private const PUBLIC_FIELDS = [
        'template' => 'magazine-cover',
        'templates' => [],
        'color' => null,
        'caption' => '',
        'hashtag' => '',
        'placement' => 'bottom-right',
    ];

    public static function catalog(): array
    {
        return json_decode(file_get_contents(resource_path('js/photobooth/templates/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function configurable(): bool
    {
        return Schema::hasColumn('events', 'photobooth_studio');
    }

    public function events(User $user): LengthAwarePaginator
    {
        abort_unless($user->is_active, 403);

        return Event::query()->where('user_id', $user->id)
            ->whereIn('status', Event::PHOTOBOOTH_PUBLIC_STATUSES)
            ->latest('starts_at')->latest('id')->paginate(12);
    }

    public function owned(User $user, int $id, bool $lock = false, bool $disabling = false): Event
    {
        abort_unless($user->is_active, 403);

        return Event::query()->where('user_id', $user->id)
            ->when(! $disabling, fn ($query) => $query->whereIn('status', Event::PHOTOBOOTH_PUBLIC_STATUSES))
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    public function toggle(User $user, int $id, bool $enabled): void
    {
        DB::transaction(function () use ($user, $id, $enabled): void {
            $event = $this->owned($user, $id, lock: true, disabling: ! $enabled);
            $event->photobooth_enabled = $enabled;
            $event->save();
        });
    }

    public function open(string $slug, bool $count): Event
    {
        $event = Event::query()->where('slug', $slug)->with('sportCategory')->firstOrFail();
        abort_unless($event->photoboothIsOpen(), 404);

        if ($count && ($event->photobooth_studio['count_views'] ?? false)) {
            // Atomic aggregate only. No visitor record or event audit log per view.
            DB::table('events')->where('id', $event->id)->increment('photobooth_opens');
        }

        return $event;
    }

    public function design(?Event $event, bool $preview = false): array
    {
        $config = $event?->photobooth_studio ?? [];
        $design = Arr::only($config, array_keys(self::PUBLIC_FIELDS)) + self::PUBLIC_FIELDS;
        foreach (self::ART as $field) {
            $design[$field] = isset($config[$field]) ? '/storage/'.$config[$field] : null;
        }
        $design['preview'] = $preview;

        return $design;
    }

    public function update(User $user, int $id, array $values): void
    {
        abort_unless($this->configurable(), 503, 'Pembaruan penyimpanan Studio belum tersedia.');
        $new = [];
        try {
            foreach (self::ART as $field) {
                if (isset($values[$field])) {
                    $new[$field] = $this->publishArt($values[$field], $id, $field);
                }
            }
            DB::transaction(function () use ($user, $id, $values, $new): void {
                $event = $this->owned($user, $id, lock: true);
                $config = Arr::only($values, [...array_keys(self::PUBLIC_FIELDS), 'start', 'end']);
                $config['count_views'] = (bool) ($values['count_views'] ?? false);
                $previous = Arr::only($event->photobooth_studio ?? [], self::ART);
                $retired = [];
                foreach ($previous as $field => $path) {
                    if (isset($new[$field]) || ! empty($values['remove_'.$field])) {
                        $retired[] = $path;
                    } else {
                        $config[$field] = $path;
                    }
                }
                $event->photobooth_studio = $config + $new;
                $event->save();
                if ($retired !== []) {
                    DB::afterCommit(fn () => Storage::disk('public')->delete($retired));
                }
            });
        } catch (Throwable $error) {
            if ($new !== []) {
                Storage::disk('public')->delete(array_values($new));
            }
            throw $error;
        }
    }

    private function publishArt(UploadedFile $file, int $id, string $field): string
    {
        // Re-encode only explicitly uploaded organizer artwork, dropping embedded metadata.
        $image = @imagecreatefromstring($file->get());
        if ($image === false) {
            throw ValidationException::withMessages([$field => 'Gambar tidak dapat dibaca.']);
        }
        imagesavealpha($image, true);
        $path = 'photobooth-branding/'.$id.'/'.Str::uuid().'.png';
        $stream = fopen('php://temp', 'w+b');
        try {
            if (! imagepng($image, $stream) || ! rewind($stream) || ! Storage::disk('public')->put($path, $stream)) {
                throw ValidationException::withMessages([$field => 'Gambar tidak dapat disimpan.']);
            }
        } finally {
            fclose($stream);
        }

        return $path;
    }
}

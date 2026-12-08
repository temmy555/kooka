<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Arr;
use Throwable;

/**
 * FileUpload variant that tolerates stored values which are already
 * absolute external URLs (http/https), not just paths on the configured
 * disk.
 *
 * Why this exists (bug found 5 Jul 2026): Room/Service/MenuItem/
 * ContentBlock were seeded with hotlinked Unsplash/Wix placeholder photos
 * (CatalogSeeder/ContentBlockSeeder) instead of files actually uploaded
 * through Filament. Filament's default FileUpload ALWAYS assumes stored
 * state is a path on the configured disk: on every form load
 * (BaseFileUpload::hydrateFiles()) it calls Storage::disk()->exists($file)
 * and SILENTLY DROPS any entry that fails — an absolute URL never "exists"
 * on the local disk, so it was removed from the field's state before the
 * admin ever touched the form. Saving the form afterwards (even for an
 * unrelated field, e.g. editing a Room's `default_units`) then persisted
 * the now-empty array, wiping the photo. This subclass overrides ONLY the
 * two hooks responsible for that: hydration (afterStateHydrated) and
 * preview-info generation (getUploadedFileUsing). Real disk-relative
 * uploads still go through the normal exists()-checked path (so genuinely
 * deleted local files are still pruned as before) — http(s) values are
 * simply treated as already-valid and passed straight through untouched.
 * Dehydration needs NO override: BaseFileUpload::saveUploadedFiles()
 * already passes any plain string (non-TemporaryUploadedFile) through
 * unchanged, so an untouched external URL naturally survives a save.
 */
class CatalogFileUpload extends FileUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->afterStateHydrated(static function (CatalogFileUpload $component): void {
            $component->rawState(
                array_filter(Arr::wrap($component->getRawState()), function (string $file) use ($component): bool {
                    if (blank($file)) {
                        return false;
                    }

                    if (static::isExternalUrl($file)) {
                        return true;
                    }

                    try {
                        return $component->getDisk()->exists($file);
                    } catch (Throwable $exception) {
                        return false;
                    }
                }),
            );
        });

        $this->getUploadedFileUsing(static function (CatalogFileUpload $component, string $file, string | array | null $storedFileNames): ?array {
            if (static::isExternalUrl($file)) {
                return [
                    'name' => basename(parse_url($file, PHP_URL_PATH) ?: $file),
                    'size' => 0,
                    'type' => null,
                    'url' => $file,
                ];
            }

            return $component->getUploadedFile($file, $storedFileNames);
        });
    }

    public static function isExternalUrl(string $value): bool
    {
        return str_starts_with($value, 'http://') || str_starts_with($value, 'https://');
    }
}

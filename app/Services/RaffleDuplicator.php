<?php

namespace App\Services;

use App\Enums\RaffleStatus;
use App\Models\Raffle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copies a raffle to set up a recurring event: its details, logo and prizes
 * (with their photos), and optionally its entries. Draw results are never
 * copied; the copy starts as a draft.
 */
class RaffleDuplicator
{
    public function duplicate(Raffle $raffle, bool $withEntries): Raffle
    {
        $copiedFiles = [];

        try {
            return DB::transaction(function () use ($raffle, $withEntries, &$copiedFiles) {
                $copy = $raffle->replicate(['status', 'current_round', 'logo_path']);
                $copy->title = Str::limit("{$raffle->title} (copy)", 255, '');
                $copy->status = RaffleStatus::Draft;
                $copy->logo_path = $this->copyFile($raffle->logo_path, 'logos', $copiedFiles);
                $copy->save();

                foreach ($raffle->prizes()->orderBy('sort_order')->orderBy('id')->get() as $prize) {
                    $prizeCopy = $prize->replicate(['raffle_id', 'photo_path']);
                    $prizeCopy->photo_path = $this->copyFile($prize->photo_path, 'prizes', $copiedFiles);
                    $copy->prizes()->save($prizeCopy);
                }

                if ($withEntries) {
                    $raffle->entries()
                        ->select(['id', 'name', 'reference', 'description'])
                        ->chunkById(1000, fn ($entries) => $copy->addEntries(
                            $entries->map->only(['name', 'reference', 'description'])->all(),
                        ));
                }

                return $copy;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($copiedFiles);

            throw $exception;
        }
    }

    /**
     * Copy a public file under a new name, so each raffle owns its files.
     *
     * @param  list<string>  $copiedFiles
     */
    private function copyFile(?string $path, string $directory, array &$copiedFiles): ?string
    {
        $disk = Storage::disk('public');

        if ($path === null || ! $disk->exists($path)) {
            return null;
        }

        $newPath = $directory.'/'.Str::random(40).'.'.pathinfo($path, PATHINFO_EXTENSION);
        $disk->copy($path, $newPath);
        $copiedFiles[] = $newPath;

        return $newPath;
    }
}

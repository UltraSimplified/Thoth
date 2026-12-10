<?php

namespace App\Http\Controllers;

use App\Season;
use App\SeasonDefinition;
use App\Services\SeasonImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SeasonImageController extends Controller
{
    /**
     * The signed-in member's own image of a definition's season. The member is never named in the URL, so it
     * cannot ask for anyone else's. Cached privately for a year: a new upload gets a new token, and so a new URL.
     */
    public function show(SeasonDefinition $definition, Season $season, SeasonImageStore $images): Response
    {
        $this->ensureSeasonOf($definition, $season);

        $disk = Storage::disk(SeasonImageStore::DISK);
        $path = $images->path($definition, $season);

        if ($images->uploadedUrl($definition, $season) === null || ! $disk->exists($path)) {
            abort(404);
        }

        return $disk->response($path, null, ['Cache-Control' => 'private, max-age=31536000, immutable']);
    }

    /**
     * Replace the member's image of a definition's season with an upload, cropped square.
     */
    public function update(Request $request, SeasonDefinition $definition, Season $season, SeasonImageStore $images): RedirectResponse
    {
        $this->ensureSeasonOf($definition, $season);

        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:20480'],
        ]);

        /** @var UploadedFile $upload */
        $upload = $request->file('image');

        if (! $images->store($definition, $season, (string) file_get_contents($upload->getRealPath()))) {
            throw ValidationException::withMessages([
                'image' => 'We could not read that image. Try a JPEG, PNG or WebP.',
            ]);
        }

        return back();
    }

    /**
     * Take away the member's image of a definition's season.
     */
    public function destroy(SeasonDefinition $definition, Season $season, SeasonImageStore $images): RedirectResponse
    {
        $this->ensureSeasonOf($definition, $season);

        $images->remove($definition, $season);

        return back();
    }

    /**
     * A season outside the definition, such as Celtic Spring, has no image to show or keep.
     */
    private function ensureSeasonOf(SeasonDefinition $definition, Season $season): void
    {
        abort_unless(in_array($season, $definition->seasons(), true), 404);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestoreBackupRequest;
use App\Services\BackupRestorer;
use Illuminate\Http\RedirectResponse;

class RestoreController extends Controller
{
    /**
     * Restore an uploaded backup, then return to the settings page with a summary.
     */
    public function store(RestoreBackupRequest $request, BackupRestorer $restorer): RedirectResponse
    {
        $counts = $restorer->restore($request->backup());

        return redirect()
            ->route('settings')
            ->with('status', $this->summary($counts));
    }

    /**
     * What was restored. Spreads are named only when the backup held some, as a version 1 backup holds none.
     *
     * @param  array{days: int, card_notes: int, spreads: int}  $counts
     */
    private function summary(array $counts): string
    {
        if ($counts['spreads'] === 0) {
            return 'Restored '.$counts['days'].' days and '.$counts['card_notes'].' card notes.';
        }

        return 'Restored '.$counts['days'].' days, '.$counts['card_notes'].' card notes and '.$counts['spreads'].' spreads.';
    }
}

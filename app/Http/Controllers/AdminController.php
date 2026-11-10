<?php

namespace App\Http\Controllers;

use App\Models\Coach;
use App\Models\Court;
use App\Models\OpeningHour;
use App\Models\Rate;
use App\Models\StaffMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Module 05 — administration of the club's reference data.
 *
 * Everything here is reference data the manager owns: the courts, the price
 * bands, the opening hours and the staff. None of it is edited by a
 * receptionist, which is why the whole controller sits behind the manager
 * role.
 */
class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin.index', [
            'courts' => Court::orderBy('display_order')->get(),
            'rates'  => Rate::orderByDesc('valid_from')->orderBy('applies_from')->get(),
            'hours'  => OpeningHour::orderBy('day_of_week')->get(),
            'staff'  => StaffMember::with('coach')->orderBy('surname')->get(),
            // day_of_week follows ISO/PHP numbering with Sunday at zero.
            'days'   => [
                0 => 'Dimanche', 1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi',
                4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche',
            ],
        ]);
    }

    public function updateCourt(Request $request, Court $court): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:60'],
            'surface'       => ['required', 'string', 'max:40'],
            'display_order' => ['required', 'integer', 'min:1', 'max:99'],
            'is_covered'    => ['nullable', 'boolean'],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        $court->update([
            'name'          => $data['name'],
            'surface'       => $data['surface'],
            'display_order' => $data['display_order'],
            'is_covered'    => $request->boolean('is_covered'),
            'is_active'     => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Terrain mis à jour.');
    }

    /**
     * A price is never edited in place. A change is a new band whose validity
     * starts on a chosen date, so that the prices charged in the past stay
     * readable exactly as they were charged (FR-08-06).
     */
    public function storeRate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label'           => ['required', 'string', 'max:60'],
            'applies_from'    => ['required', 'date_format:H:i'],
            'applies_to'      => ['required', 'date_format:H:i', 'after:applies_from'],
            'standard_amount' => ['required', 'numeric', 'min:0', 'max:9999'],
            'member_amount'   => ['required', 'numeric', 'min:0', 'max:9999'],
            'valid_from'      => ['required', 'date'],
        ]);

        Rate::create($data + ['valid_until' => null]);

        return back()->with('status', 'Nouveau tarif enregistré. Les réservations déjà vendues gardent leur prix.');
    }

    public function updateHours(Request $request): RedirectResponse
    {
        $request->validate([
            'hours'              => ['required', 'array'],
            'hours.*.opens_at'   => ['required', 'date_format:H:i'],
            'hours.*.closes_at'  => ['required', 'date_format:H:i', 'after:hours.*.opens_at'],
        ]);

        foreach ($request->input('hours') as $id => $row) {
            OpeningHour::whereKey($id)->update([
                'opens_at'  => $row['opens_at'],
                'closes_at' => $row['closes_at'],
                'is_closed' => isset($row['is_closed']),
            ]);
        }

        return back()->with('status', 'Horaires d\'ouverture mis à jour.');
    }

    public function toggleStaff(StaffMember $staff): RedirectResponse
    {
        $staff->update(['active' => ! $staff->active]);

        if ($coach = $staff->coach) {
            $coach->update(['active' => $staff->active]);
        }

        return back()->with('status', $staff->active
            ? $staff->full_name.' est de nouveau actif.'
            : $staff->full_name.' est désormais inactif.');
    }
}

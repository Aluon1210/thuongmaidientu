<?php

namespace App\Modules\Nen\Http\Controllers;

use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Doi "Dang lam o": chi chon duoc don vi minh co phan cong.
 * Ve trang tong quan vi trang dang mo co the nam ngoai pham vi moi.
 */
class SwitchActiveOrgUnitController extends Controller
{
    public function __invoke(Request $request, int $orgUnit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->assignments()->where('org_unit_id', $orgUnit)->exists(), 403);

        $request->session()->put(SetActiveOrgUnit::SESSION_KEY, $orgUnit);

        return redirect()->route('filament.admin.pages.dashboard');
    }
}

<?php

namespace App\Modules\Nen\Http\Middleware;

use App\Modules\Nen\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chon phan cong dang dung cho request nay: don vi luu trong session neu nguoi dung
 * con phan cong o do, neu khong thi lay phan cong o cap cao nhat cua ho.
 * Sau buoc nay, quyen (spatie) va pham vi du lieu deu tinh theo don vi do.
 */
class SetActiveOrgUnit
{
    public const SESSION_KEY = 'active_org_unit_id';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $assignments = $user->assignments()
                ->join('org_units', 'org_units.id', '=', 'org_unit_id')
                ->orderBy('org_units._lft')
                ->pluck('org_unit_id');

            $active = (int) $request->session()->get(self::SESSION_KEY);

            if (! $assignments->contains($active)) {
                $active = $assignments->first();
                $request->session()->put(self::SESSION_KEY, $active);
            }

            setPermissionsTeamId($active);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }

        return $next($request);
    }
}

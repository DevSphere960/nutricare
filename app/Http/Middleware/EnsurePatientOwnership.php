<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * IDOR guard: any route carrying a {patient} parameter is only reachable by the
 * nutritionist the patient is assigned to. Returns 404 (not 403) so that patient
 * ids belonging to other clinicians cannot be enumerated.
 */
class EnsurePatientOwnership
{
    public function handle(Request $request, Closure $next): Response
    {
        $patient = $request->route('patient');
        if ($patient === null) {
            return $next($request);
        }

        if (! $patient instanceof User) {
            $patient = User::withTrashed()->find($patient);
        }

        $user = $request->user();
        $owns = $patient
            && $patient->isPatient()
            && $user?->isNutritionist()
            && (int) $patient->patientProfile?->nutritionist_id === (int) $user->id;

        abort_unless($owns, 404);

        return $next($request);
    }
}

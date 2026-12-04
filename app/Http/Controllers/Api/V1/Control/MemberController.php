<?php

namespace App\Http\Controllers\Api\V1\Control;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\MemberAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Consulta cuentas del equipo y cierra sus sesiones. */
class MemberController extends Controller
{
    public function index(): JsonResponse
    {
        $members = User::query()
            ->join('team_profiles as p', 'p.user_id', '=', 'users.id_user')
            ->orderBy('p.sort_order')
            ->get('users.*')
            ->map(fn (User $user) => [
                'id' => (string) $user->getKey(),
                'code' => $user->code,
                'name' => $user->name,
                'title' => $user->title,
            ]);

        return response()->json(['data' => $members]);
    }

    public function revoke(Request $request, string $member): Response
    {
        MemberAccess::revokeSessions($this->teamMember($member), $request->user());

        return response()->noContent();
    }

    private function teamMember(string $id): User
    {
        return User::query()
            ->whereIn('id_user', DB::table('team_profiles')->select('user_id'))
            ->find($id)
            ?? throw ApiException::notFound('Solo se cambian las cuentas del equipo.');
    }
}

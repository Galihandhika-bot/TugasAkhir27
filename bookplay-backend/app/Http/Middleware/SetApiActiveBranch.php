<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Versi token-aware dari SetActiveBranch untuk `/api/v1/admin/*`.
 *
 * Aplikasi mobile tidak punya sesi, jadi cabang aktif dibaca dari kolom
 * `personal_access_tokens.branch_id` yang diisi saat token diterbitkan.
 *
 * Nilai 0 (atau kosong) untuk super admin berarti gabungan semua cabang,
 * sama seperti `admin_active_branch_id = 0` di web.
 */
class SetApiActiveBranch
{
    public function __construct(private readonly BranchContext $branchContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->branchContext->refresh();

        $user = $request->user();

        if ($user !== null && $user->isAdmin()) {
            $tokenBranchId = $user->currentAccessToken()?->branch_id;

            if ($user->isSuperAdmin()) {
                $this->branchContext->set(
                    $tokenBranchId ? Branch::query()->find((int) $tokenBranchId) : null
                );

                // Super admin boleh memilih cabang lewat request (`branch_id` di query
                // atau body); 0 = tetap mode semua cabang. Admin cabang tidak pernah
                // dibaca dari request — cabangnya selalu dari token (aturan A2).
                $requested = $request->input('branch_id');

                if (is_numeric($requested)) {
                    $requested = (int) $requested;

                    if ($requested === 0) {
                        $this->branchContext->set(null);
                    } else {
                        $branch = Branch::query()->find($requested);

                        if ($branch === null) {
                            throw new HttpResponseException(response()->json([
                                'success' => false,
                                'message' => 'Cabang tidak ditemukan.',
                            ], 422));
                        }

                        $this->branchContext->set($branch);
                    }
                }
            } else {
                $branch = $tokenBranchId ? Branch::query()->find((int) $tokenBranchId) : null;
                $branch ??= $user->branch ?? $user->adminBranches()->first();

                $this->branchContext->set($branch);
            }
        }

        return $next($request);
    }
}

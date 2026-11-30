<?php

namespace App\Http\Middleware;

use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetActiveBranch
{
    public function __construct(private readonly BranchContext $branchContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->branchContext->refresh();

        $branch = $this->branchContext->branch();

        View::share('currentBranch', $branch);
        View::share('isSuperAdmin', (bool) $request->user()?->isSuperAdmin());
        View::share('allBranches', $this->branchContext->isAllBranches());
        View::share('branchOptions', $request->user()?->isSuperAdmin()
            ? \App\Models\Branch::query()->orderBy('name')->get()
            : collect());

        return $next($request);
    }
}

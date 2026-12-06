<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BranchNotificationMail;
use App\Models\Branch;
use App\Services\AdminReauth;
use App\Services\BranchActions;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function __construct(private readonly BranchActions $actions) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Branch::class);

        return view('admin.branches.index', [
            'branches' => Branch::query()
                ->withCount(['rooms', 'staff', 'bookings'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Branch::class);

        return view('admin.branches.form', ['branch' => new Branch(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Branch::class);

        $branch = Branch::create($this->validated($request) + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log('branch.create', "Cabang {$branch->name} dibuat.", $branch);

        return redirect()->route('admin.branches.index')
            ->with('success', "Cabang {$branch->name} dibuat. Lengkapi alamat dan telepon agar tampil di aplikasi.");
    }

    public function edit(Branch $branch): View
    {
        Gate::authorize('update', $branch);

        return view('admin.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        Gate::authorize('update', $branch);

        $branch->update($this->validated($request, $branch) + [
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLogger::log('branch.update', "Cabang {$branch->name} diperbarui.", $branch);

        return redirect()->route('admin.branches.index')->with('success', "Cabang {$branch->name} diperbarui.");
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        Gate::authorize('delete', $branch);

        try {
            $result = $this->actions->destroy($branch);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.branches.index')->with('success', $result['message']);
    }

    /** Ganti cabang aktif (super admin saja). */
    /**
     * Ganti cabang aktif (super admin).
     *
     * Sengaja diperlakukan sebagai login ulang: kata sandi + kode Google
     * Authenticator wajib dikirim ulang supaya sesi yang tertinggal di meja
     * admin tidak bisa memindahkan data ke cabang lain hanya dengan satu klik.
     */
    public function switch(Request $request, AdminReauth $reauth): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'branch_id' => ['required', 'integer'],
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ], [], [
            'branch_id' => 'cabang',
            'password' => 'kata sandi',
            'code' => 'kode 2FA',
        ]);

        $user = $request->user();
        $failure = $reauth->failure($user, $data['password'], $data['code']);

        if ($failure !== null) {
            return back()
                ->withErrors(['password' => $failure])
                ->withInput(['branch_id' => $data['branch_id']]);
        }

        try {
            $result = $this->actions->switch($user, (int) $data['branch_id']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $request->session()->put('admin_active_branch_id', $result['branch']?->id ?? 0);

        ActivityLogger::log(
            'branch.switch',
            "Cabang aktif diganti menjadi {$result['branch']?->name} setelah verifikasi ulang 2FA.",
            $result['branch']
        );

        return redirect()->route('admin.dashboard')->with('success', $result['message']);
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        return $request->validate([
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('branches', 'code')->ignore($branch?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ], [], [
            'code' => 'kode cabang',
            'name' => 'nama cabang',
            'city' => 'kota',
            'address' => 'alamat',
            'phone' => 'telepon',
            'email' => 'email cabang',
        ]);
    }

    /**
     * Kirim email percobaan ke alamat notifikasi cabang.
     */
    public function testEmail(Branch $branch): RedirectResponse
    {
        Gate::authorize('update', $branch);

        $to = trim((string) $branch->email);

        if ($to === '') {
            return back()->withErrors(['email' => 'Isi email cabang terlebih dahulu.']);
        }

        try {
            Mail::to($to)->send(new BranchNotificationMail(
                "PlayBook — Tes email {$branch->name}",
                "Tes email PlayBook untuk cabang {$branch->name}.\n\n".
                "Jika email ini diterima, alamat notifikasi cabang sudah benar.\n".
                'Dikirim: '.now()->translatedFormat('d F Y H:i').' WIB',
                $to
            ));
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['email' => 'Gagal mengirim email: '.$e->getMessage()]);
        }

        ActivityLogger::log('branch.email_test', "Email tes dikirim ke {$to} ({$branch->name}).", $branch);

        return back()->with('success', "Email tes dikirim ke {$to}.");
    }
}

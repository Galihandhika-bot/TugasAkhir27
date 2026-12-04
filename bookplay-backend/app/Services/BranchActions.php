<?php

namespace App\Services;

use App\Mail\BranchNotificationMail;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Aturan cabang — dipakai web (`Admin\BranchController`) dan API
 * (`Api\AdminController`) supaya penonaktifan, penghapusan, dan ganti cabang
 * aktif tidak pernah berbeda antara dua kanal (A1/A6).
 */
class BranchActions
{
    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function payload(array $validated, bool $isActive): array
    {
        return $validated + ['is_active' => $isActive];
    }

    /**
     * Hapus atau nonaktifkan cabang.
     *
     * Cabang dengan booking mendatang tidak boleh hilang; cabang yang sudah punya
     * data (room/booking/staff) hanya dinonaktifkan agar riwayat tetap utuh.
     *
     * @return array{message: string, deactivated: bool}
     *
     * @throws ValidationException
     */
    public function destroy(Branch $branch): array
    {
        $upcoming = $branch->bookings()
            ->whereDate('booking_date', '>=', today())
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($upcoming) {
            throw ValidationException::withMessages([
                'branch' => "Cabang {$branch->name} masih memiliki booking mendatang. Selesaikan atau batalkan dulu sebelum menonaktifkan.",
            ]);
        }

        if ($branch->rooms()->exists() || $branch->bookings()->exists() || $branch->staff()->exists()) {
            $branch->update(['is_active' => false]);

            return [
                'message' => "Cabang {$branch->name} dinonaktifkan karena sudah memiliki data. Riwayat tetap tersimpan.",
                'deactivated' => true,
            ];
        }

        $branch->delete();

        return ['message' => 'Cabang dihapus.', 'deactivated' => false];
    }

    /**
     * Ganti cabang aktif di session (`admin_active_branch_id`).
     *
     * `0` berarti mode "semua cabang" (hanya berlaku untuk super admin).
     *
     * @return array{branch: ?Branch, message: string}
     *
     * @throws ValidationException
     */
    public function switch(User $user, int $branchId): array
    {
        if (! $user->isSuperAdmin()) {
            throw ValidationException::withMessages(['branch_id' => 'Hanya super admin yang boleh mengganti cabang aktif.']);
        }

        if ($branchId === 0) {
            return ['branch' => null, 'message' => 'Menampilkan gabungan semua cabang.'];
        }

        $branch = Branch::query()->find($branchId);

        if ($branch === null) {
            throw ValidationException::withMessages(['branch_id' => 'Cabang tidak ditemukan.']);
        }

        if (! $branch->is_active) {
            throw ValidationException::withMessages(['branch_id' => "Cabang {$branch->name} sedang nonaktif."]);
        }

        return ['branch' => $branch, 'message' => "Cabang aktif: {$branch->name}."];
    }

    /**
     * Kirim email percobaan ke alamat notifikasi cabang.
     *
     * @throws ValidationException
     */
    public function sendTestEmail(Branch $branch): string
    {
        $to = trim((string) $branch->email);

        if ($to === '') {
            throw ValidationException::withMessages(['email' => 'Isi email cabang terlebih dahulu.']);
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

            throw ValidationException::withMessages(['email' => 'Gagal mengirim email: '.$e->getMessage()]);
        }

        return "Email tes dikirim ke {$to}.";
    }
}

# Prompt Library Development BookPlay

Kumpulan prompt siap pakai untuk membantu pengembangan BookPlay dengan coding agent. Pilih prompt yang paling sesuai, isi bagian bertanda `[ ... ]`, lalu sertakan error, screenshot, endpoint, atau contoh data yang relevan.

## Cara menggunakan

- Berikan satu tujuan yang spesifik; pecah pekerjaan besar menjadi beberapa tahap.
- Sertakan perilaku yang diharapkan, perilaku saat ini, dan langkah reproduksi bila sedang memperbaiki bug.
- Minta agent memeriksa implementasi dan test terdekat sebelum mengubah kode.
- Untuk perubahan lintas Android dan backend, minta agent menjaga kontrak API dan menguji kedua sisi.
- Tinjau diff sebelum menerima perubahan, terutama migration, autentikasi, pembayaran, dan data pengguna.

## Konteks bersama

Tempelkan bagian ini di awal prompt bila coding agent belum membaca instruksi repositori:

```text
Kamu membantu mengembangkan BookPlay, platform booking ruang PlayStation.

Struktur dan teknologi:
- Android pelanggan: Kotlin, Jetpack Compose, MVVM, StateFlow, Navigation Compose, Retrofit/OkHttp, Room.
- Backend dan web admin: Laravel, PHP, REST API, Blade, JavaScript, CSS/Tailwind, MySQL.
- Pembayaran: Midtrans Snap.
- Dokumentasi proyek: PRD.md, AGENTS.md, docs/README.md, docs/api.md, docs/android.md.

Aturan kerja:
- Periksa AGENTS.md yang berlaku, lalu baca implementasi dan test terdekat sebelum mengedit.
- Buat perubahan sekecil mungkin dan ikuti pola kode yang sudah ada. Jangan refactor area yang tidak terkait.
- Jangan mengubah kontrak endpoint yang sudah dipakai Android tanpa memperbarui Android dan dokumentasi API terkait.
- Pertahankan dukungan multi-cabang, autentikasi/otorisasi, dan validasi server sesuai perilaku yang ada.
- Jangan membaca, menampilkan, atau mengubah rahasia di .env maupun kredensial lokal.
- Tambahkan atau perbarui test untuk perilaku yang berubah. Jalankan pemeriksaan terfokus yang tersedia dan laporkan hasilnya.
- Jangan mengklaim test berhasil jika belum dijalankan. Sebutkan file yang diubah, keputusan penting, dan risiko yang tersisa.
- Semua teks UI untuk pengguna menggunakan Bahasa Indonesia, kecuali istilah teknis yang lazim.
```

## 1. Implementasi fitur lintas modul

```text
Implementasikan fitur berikut: [jelaskan fitur dan manfaat bagi pengguna].

Perilaku yang diharapkan:
- [perilaku 1]
- [perilaku 2]
- [validasi, izin, status offline, atau kondisi batas]

Sebelum mengubah kode, telusuri alur yang sudah ada dari UI Android/admin ke API, service, model, dan database yang relevan. Identifikasi kontrak API dan test terdekat. Setelah itu implementasikan perubahan minimal pada modul yang memang diperlukan.

Perbarui test dan dokumentasi terkait. Jalankan test atau pemeriksaan paling terfokus untuk perubahan ini. Di akhir, rangkum alur yang berubah, file utama, hasil validasi, dan hal yang belum dapat diverifikasi.
```

## 2. Fitur Android

```text
Tambahkan/perbaiki fitur Android berikut: [nama fitur dan hasil yang diinginkan].

Lokasi atau layar terkait: [screen/route bila diketahui].
Kondisi yang perlu ditangani: [loading, kosong, error, offline, sukses, izin ditolak].

Telusuri state di ViewModel, composable terkait, repository, model API, dan test yang sudah ada. Pertahankan pola arsitektur dan navigasi saat ini. Jangan membuat panggilan jaringan blocking di main thread atau menghapus perilaku offline yang sudah ada.

Tambahkan/perbarui test unit yang relevan. Jalankan test Android paling sempit yang mencakup perubahan, lalu laporkan hasil dan keterbatasan verifikasi.
```

## 3. Fitur backend, admin, atau API

```text
Implementasikan perubahan Laravel berikut: [fitur/perilaku].

Pengguna dan izin: [role yang boleh melakukan aksi].
Endpoint/halaman terkait: [route bila diketahui].
Input dan hasil yang diharapkan: [contoh ringkas].

Periksa route, controller, service/model, policy atau middleware, validasi, resource/response, dan test terdekat. Ikuti pola Laravel yang dipakai proyek. Validasi dan otorisasi harus dilakukan di server; jangan hanya mengandalkan kontrol UI.

Jika response API berubah, jelaskan dampaknya ke aplikasi Android dan perbarui model/service/test Android bila diperlukan. Tambahkan test Laravel untuk jalur sukses dan penolakan penting. Jalankan test terfokus dan rangkum hasilnya.
```

## 4. Perubahan database atau migration

```text
Saya perlu mengubah skema/data untuk: [kebutuhan].

Data lama yang harus tetap aman: [jelaskan].
Aturan relasi, indeks, nullability, atau penghapusan: [jelaskan].

Periksa migration, model, factory/seeder, dan pemakaian kolom terkait. Buat migration baru yang aman untuk data yang sudah ada; jangan mengedit migration lama yang mungkin telah dijalankan kecuali saya secara eksplisit meminta itu. Pertimbangkan nilai default, backfill, foreign key, rollback, dan dampak multi-cabang.

Tambahkan test yang membuktikan perilaku data penting. Jangan menjalankan perintah yang menghapus atau mereset database. Sebelum menyimpulkan, jelaskan langkah migration dan cara memverifikasinya.
```

## 5. Investigasi dan perbaikan bug

```text
Investigasi bug berikut tanpa mengubah kode terlebih dahulu:

Gejala: [apa yang terjadi]
Hasil yang diharapkan: [apa yang seharusnya terjadi]
Langkah reproduksi: [langkah]
Error/log terkait: [tempel pesan yang sudah disanitasi]
Lingkungan: [Android/backend/browser, versi atau kondisi jaringan]

Telusuri jalur kode paling dekat dengan gejala. Berikan hipotesis akar masalah yang bisa diuji dan satu pemeriksaan terfokus untuk membedakannya. Setelah penyebab didukung bukti, perbaiki bagian terkecil yang bertanggung jawab, tambahkan regresi test, dan jalankan pemeriksaan terfokus. Jangan mencetak token, password, data pribadi, atau isi rahasia konfigurasi ke log.
```

## 6. Menambahkan atau memperbaiki test

```text
Buat/perbarui test untuk perilaku berikut: [perilaku].

Skenario wajib:
- Sukses: [hasil]
- Input/kondisi tidak valid: [hasil]
- Batas penting atau akses ditolak: [hasil]

Periksa pola dan helper test yang sudah digunakan. Utamakan test yang memverifikasi perilaku dari batas modul, bukan detail implementasi internal. Jangan mengubah kode produksi hanya untuk membuat assertion menjadi hijau tanpa memastikan perilaku yang benar.

Jalankan test yang baru atau paling dekat. Jika gagal, jelaskan apakah kegagalan berasal dari perubahan ini atau kondisi lingkungan/test yang sudah ada.
```

## 7. Perbaikan UI/UX

```text
Perbaiki UI/UX pada [halaman/layar/komponen] untuk tugas pengguna berikut: [tugas].

Masalah saat ini: [masalah].
Kendala: [komponen/desain yang harus dipertahankan, perangkat, aksesibilitas].

Baca design system dan pola layar sejenis sebelum mengubah tampilan. Pertahankan fitur dan integrasi yang ada. Pastikan state loading, kosong, error, disabled, dan sukses ditangani sesuai kebutuhan; teks UI berbahasa Indonesia; layout tidak bertumpuk pada ukuran layar kecil; dan kontrol tetap dapat diakses keyboard atau screen reader bila relevan.

Hindari perubahan visual di luar halaman yang diminta. Jelaskan cara memverifikasi perubahan secara manual dan otomatis.
```

Untuk overhaul menyeluruh, gunakan juga [ui-ux-overhaul-playbook.md](ui-ux-overhaul-playbook.md).

## 8. Code review

```text
Lakukan code review terhadap perubahan berikut: [diff, commit, atau file].

Fokus pada bug, regresi perilaku, keamanan/otorisasi, konsistensi transaksi dan data, kompatibilitas API Android-backend, serta test yang hilang. Jangan mengubah file.

Laporkan temuan terlebih dahulu, urutkan dari paling serius. Untuk tiap temuan, sertakan file dan lokasi, kondisi pemicu, dampak, dan perbaikan yang disarankan. Jika tidak ada temuan, nyatakan itu dengan jelas dan sebutkan risiko atau cakupan test yang belum terverifikasi.
```

## 9. Sinkronisasi dokumentasi

```text
Perbarui dokumentasi BookPlay agar sesuai dengan implementasi perubahan berikut: [ringkasan atau file terkait].

Periksa dokumentasi yang sudah ada sebelum menambahkan file baru. Perbarui sumber dokumentasi yang tepat, misalnya docs/api.md untuk kontrak API, docs/android.md untuk perilaku/build Android, atau docs/README.md untuk arsitektur dan setup. Jangan menyalin seluruh isi dokumen lain.

Pastikan contoh perintah, nama endpoint, konfigurasi, status fitur, dan langkah verifikasi cocok dengan kode. Jangan memasukkan nilai rahasia atau kredensial nyata. Rangkum dokumen yang diperbarui dan bagian yang belum dapat dikonfirmasi.
```

## 10. Pemeriksaan sebelum rilis

```text
Bantu verifikasi perubahan BookPlay untuk rilis: [fitur/versi/target lingkungan]. Jangan deploy, mengubah data produksi, atau menjalankan tindakan destruktif.

Periksa perubahan, test yang relevan, konfigurasi yang dibutuhkan tanpa menampilkan nilai rahasia, kompatibilitas API, migration, dan langkah manual yang penting. Pilih perintah validasi yang sesuai dengan modul yang berubah.

Berikan checklist yang berisi perintah atau langkah verifikasi, hasil aktual setiap pemeriksaan yang dijalankan, risiko yang tersisa, serta keputusan yang masih memerlukan konfirmasi. Bedakan dengan jelas antara hal yang sudah diuji dan yang hanya ditinjau dari kode.
```

## Catatan keamanan

- Sebelum membagikan log atau request, hapus token, password, email/nomor pribadi, dan kredensial pembayaran.
- Gunakan kredensial sandbox untuk pengembangan pembayaran; jangan menaruh secret di prompt, source control, atau dokumentasi.
- Minta persetujuan eksplisit sebelum menjalankan perubahan destruktif, migrasi terhadap data penting, atau deployment.

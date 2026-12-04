package com.example.ukomp.data.admin

import okhttp3.ResponseBody
import java.io.File

/**
 * Laporan — docs/api-admin.md bagian 12.
 *
 * Export CSV/PDF diunduh ke folder aplikasi (`filesDir/laporan`) lalu path-nya
 * ditampilkan ke admin; berkas juga bisa dibuka dari aplikasi lain.
 */
class AdminReportRepository(context: android.content.Context) {

    private val appContext = context.applicationContext

    private val api = AdminApiClient.create(appContext)

    fun summary(
        startDate: String,
        endDate: String,
        status: String?,
        done: (AdminReportData?, String?) -> Unit
    ) {
        api.reports(startDate = startDate, endDate = endDate, status = status).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    fun downloadCsv(
        startDate: String,
        endDate: String,
        status: String?,
        done: (File?, String?, String?) -> Unit
    ) = download(
        call = { api.exportReportCsv(startDate = startDate, endDate = endDate, status = status) },
        extension = "csv",
        startDate = startDate,
        endDate = endDate,
        done = done
    )

    fun downloadPdf(
        startDate: String,
        endDate: String,
        status: String?,
        done: (File?, String?, String?) -> Unit
    ) = download(
        call = { api.exportReportPdf(startDate = startDate, endDate = endDate, status = status) },
        extension = "pdf",
        startDate = startDate,
        endDate = endDate,
        done = done
    )

    private fun download(
        call: () -> retrofit2.Call<ResponseBody>,
        extension: String,
        startDate: String,
        endDate: String,
        done: (File?, String?, String?) -> Unit
    ) {
        val response = try {
            call().execute()
        } catch (_: Throwable) {
            done(null, null, "Berkas laporan gagal diunduh. Periksa koneksi lalu coba lagi.")
            return
        }

        if (!response.isSuccessful) {
            val message = try {
                response.errorBody()?.string()
            } catch (_: Throwable) {
                null
            }

            done(null, null, message?.takeIf { it.isNotBlank() }?.let { "Server menolak ekspor laporan." } ?: "Server menolak ekspor laporan.")
            return
        }

        val body = response.body()

        if (body == null) {
            done(null, null, "Berkas laporan kosong.")
            return
        }

        val directory = File(appContext.filesDir, "laporan").apply { mkdirs() }
        val file = File(directory, "laporan-${startDate}_$endDate.$extension")

        try {
            body.byteStream().use { input ->
                file.outputStream().use { output -> input.copyTo(output) }
            }
        } catch (_: Throwable) {
            done(null, null, "Berkas laporan gagal disimpan.")
            return
        } finally {
            body.close()
        }

        done(file, "Laporan ${extension.uppercase()} tersimpan: ${file.name}", null)
    }
}

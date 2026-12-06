package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminAuthRepository
import com.example.ukomp.data.admin.AdminSession
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

enum class AdminStage { PASSWORD, TWO_FACTOR, SETUP }

data class AdminUiState(
    val session: AdminSession? = null,
    val stage: AdminStage = AdminStage.PASSWORD,
    val loading: Boolean = false,
    val error: String? = null,
    val setupSecret: String = "",
    val recoveryCodes: List<String> = emptyList()
)

/**
 * State login admin. Berdiri sendiri supaya alur customer di MainActivity
 * tidak ikut berubah.
 */
class AdminViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminAuthRepository(app)

    private val _state = MutableStateFlow(AdminUiState(session = repository.session))

    val state = _state.asStateFlow()

    fun login(email: String, password: String) {
        if (email.isBlank() || password.isBlank()) {
            _state.value = _state.value.copy(error = "Email dan kata sandi wajib diisi.")
            return
        }

        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.login(email, password) { data, error ->
                if (error != null || data == null) {
                    _state.value = _state.value.copy(loading = false, error = error ?: "Login gagal.")
                    return@login
                }

                if (data.two_factor_setup_required) {
                    loadSetup()
                    return@login
                }

                _state.value = _state.value.copy(
                    loading = false,
                    stage = AdminStage.TWO_FACTOR,
                    error = null
                )
            }
        }
    }

    fun verifyCode(code: String) {
        if (code.length < 6) {
            _state.value = _state.value.copy(error = "Kode harus 6 digit.")
            return
        }

        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.twoFactor(code) { session, error ->
                _state.value = if (session != null) {
                    _state.value.copy(loading = false, session = session, error = null)
                } else {
                    _state.value.copy(loading = false, error = error ?: "Kode ditolak.")
                }
            }
        }
    }

    fun useRecoveryCode(code: String) {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.recovery(code) { session, error ->
                _state.value = if (session != null) {
                    _state.value.copy(loading = false, session = session, error = null)
                } else {
                    _state.value.copy(loading = false, error = error ?: "Kode pemulihan ditolak.")
                }
            }
        }
    }

    fun confirmSetup(code: String) {
        if (code.length < 6) {
            _state.value = _state.value.copy(error = "Kode harus 6 digit.")
            return
        }

        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.confirmSetup(code) { session, codes, error ->
                _state.value = if (session != null) {
                    _state.value.copy(
                        loading = false,
                        session = session,
                        recoveryCodes = codes,
                        error = null
                    )
                } else {
                    _state.value.copy(loading = false, error = error ?: "Aktivasi gagal.")
                }
            }
        }
    }

    fun startOver() {
        repository.cancelChallenge()
        _state.value = _state.value.copy(
            stage = AdminStage.PASSWORD,
            loading = false,
            error = null,
            setupSecret = ""
        )
    }

    fun dismissError() {
        _state.value = _state.value.copy(error = null)
    }

    fun dismissRecoveryCodes() {
        _state.value = _state.value.copy(recoveryCodes = emptyList())
    }

    /**
     * Token admin ditolak server (401): buang sesi lokal dan tampilkan login.
     * Tanpa ini pengguna terjebak di panel admin yang seluruh aksinya gagal.
     */
    fun sessionExpired() {
        repository.clearSession()
        _state.value = AdminUiState(
            session = null,
            stage = AdminStage.PASSWORD,
            error = "Sesi admin berakhir. Masuk ulang untuk melanjutkan."
        )
    }

    fun logout() {
        _state.value = _state.value.copy(loading = true)

        viewModelScope.launch {
            repository.logout {
                _state.value = AdminUiState()
            }
        }
    }

    /** Cabut token di semua perangkat (ponsel hilang / ganti perangkat). */
    fun logoutAll() {
        _state.value = _state.value.copy(loading = true)

        viewModelScope.launch {
            repository.logoutAll {
                _state.value = AdminUiState()
            }
        }
    }

    private fun loadSetup() {
        repository.loadSetup { data, error ->
            _state.value = if (data != null) {
                _state.value.copy(
                    loading = false,
                    stage = AdminStage.SETUP,
                    setupSecret = data.secret,
                    error = null
                )
            } else {
                _state.value.copy(
                    loading = false,
                    error = error ?: "Tidak dapat memuat kode aktivasi."
                )
            }
        }
    }
}

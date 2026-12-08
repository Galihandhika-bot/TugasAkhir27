package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminActivityLogEntry
import com.example.ukomp.data.admin.AdminActivityLogRepository
import com.example.ukomp.data.admin.keepLoaded
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminActivityLogsUiState(
    val loading: Boolean = false,
    val entries: List<AdminActivityLogEntry> = emptyList(),
    val actions: List<String> = emptyList(),
    val action: String? = null,
    val date: String = "",
    val query: String = "",
    val page: Int = 1,
    val lastPage: Int = 1,
    val total: Int = 0,
    val loadingMore: Boolean = false,
    val error: String? = null,
    val notice: String? = null
)

/**
 * Log aktivitas (G5): daftar + filter aksi/tanggal/cari + muat halaman berikutnya.
 *
 * Server tetap sumber kebenaran (pagination & scoping cabang).
 */
class AdminActivityLogsViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminActivityLogRepository(app)

    private val _state = MutableStateFlow(AdminActivityLogsUiState())

    val state = _state.asStateFlow()

    init {
        load(page = 1, append = false)
    }

    fun refresh() {
        if (_state.value.loading) return

        load(page = 1, append = false)
    }

    fun setAction(action: String?) {
        _state.value = _state.value.copy(action = action)
        load(page = 1, append = false)
    }

    fun setDate(date: String) {
        _state.value = _state.value.copy(date = date.take(10))
        load(page = 1, append = false)
    }

    fun setQuery(query: String) {
        _state.value = _state.value.copy(query = query)
        load(page = 1, append = false)
    }

    fun loadMore() {
        val state = _state.value

        if (state.loadingMore || state.page >= state.lastPage) return

        load(page = state.page + 1, append = true)
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun load(page: Int, append: Boolean) {
        val state = _state.value
        _state.value = state.copy(
            loading = !append,
            loadingMore = append,
            error = null
        )

        viewModelScope.launch {
            repository.list(state.action, state.date, state.query, page) { data, actions, error ->
                val entries = if (append) {
                    _state.value.entries + (data?.data ?: emptyList())
                } else {
                    data?.data ?: emptyList()
                }

                _state.value = _state.value.copy(
                    loading = false,
                    loadingMore = false,
                    // Jaringan putus tidak mengosongkan catatan yang sudah tampil.
                    entries = keepLoaded(_state.value.entries, entries, error),
                    actions = actions ?: _state.value.actions,
                    page = data?.current_page ?: page,
                    lastPage = data?.last_page ?: 1,
                    total = data?.total ?: _state.value.total,
                    error = error
                )
            }
        }
    }
}

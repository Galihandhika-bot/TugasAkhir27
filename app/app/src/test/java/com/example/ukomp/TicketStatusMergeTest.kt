package com.example.ukomp

import com.example.ukomp.data.model.BookingResponseItem
import com.example.ukomp.data.model.TicketResponse
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

class TicketStatusMergeTest {

    private fun booking(id: Int, branch: String) = Booking(
        id = "BK-$id", room = "REGULAR", date = "2026-12-01", time = "19:00", duration = 2,
        roomPrice = 10000, food = "", foodTotal = 0, bundle = "", bundlePrice = 0,
        paid = true, serverId = id, branch = branch
    )

    @Test
    fun status_tiket_hanya_menempel_ke_booking_dengan_id_yang_sama() {
        val gedangan = booking(10, "PlayBook Gedangan")
        val buduran = booking(20, "PlayBook Buduran")

        // ID tiket (99) sengaja berbeda dari ID booking (10).
        val ticket = TicketResponse(
            id = 99,
            status = "paid",
            checked_in_at = "2026-12-01T10:00:00+07:00",
            checked_out_at = null,
            booking = BookingResponseItem(
                id = 10,
                booking_code = "BK-10",
                room = null,
                bundle = null,
                booking_date = "2026-12-01",
                start_time = "19:00",
                end_time = "21:00",
                duration_hours = 2,
                room_price_per_hour = 10000,
                fnb_subtotal = 0,
                bundle_price = 0,
                total_amount = 20000,
                status = "confirmed",
                items = null,
                transaction = null,
                ticket = null
            )
        )

        val merged = applyTicketStatus(listOf(gedangan, buduran), listOf(ticket))

        assertEquals("2026-12-01T10:00:00+07:00", merged[0].checkedInAt)
        assertEquals("PlayBook Gedangan", merged[0].branch)
        assertNull(merged[1].checkedInAt)
        assertEquals("PlayBook Buduran", merged[1].branch)
    }
}

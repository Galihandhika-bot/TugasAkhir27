package com.example.ukomp

import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class BundleTimeSlotTest {
    @Test
    fun slots_start_at_opening_and_stop_when_package_still_fits() {
        val slots = bundleTimeSlots("10:00" to "22:00", 4)
        assertEquals("10:00", slots.first())
        assertEquals("18:00", slots.last())
        assertTrue(slots.contains("15:00"))
    }

    @Test
    fun shorter_package_gets_later_last_slot() {
        val slots = bundleTimeSlots("10:00" to "22:00", 2)
        assertEquals("20:00", slots.last())
    }

    @Test
    fun no_slots_when_hours_unknown_or_package_does_not_fit() {
        assertTrue(bundleTimeSlots(null, 2).isEmpty())
        assertTrue(bundleTimeSlots("10:00" to "12:00", 4).isEmpty())
    }
}

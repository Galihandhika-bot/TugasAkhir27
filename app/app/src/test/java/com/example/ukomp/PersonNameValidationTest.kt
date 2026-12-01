package com.example.ukomp

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class PersonNameValidationTest {

    @Test
    fun letters_and_spaces_are_valid() {
        assertTrue(isValidPersonName("Galih Andhika"))
        assertTrue(isValidPersonName("Budi"))
        assertTrue(isValidPersonName("Putri Ayu Lestari"))
    }

    @Test
    fun numbers_and_symbols_are_rejected() {
        assertFalse(isValidPersonName("Galih123"))
        assertFalse(isValidPersonName("Galih @ndhika"))
        assertFalse(isValidPersonName("Budi_Budi"))
        assertFalse(isValidPersonName("Anak-1"))
    }

    @Test
    fun leading_or_trailing_space_is_rejected() {
        assertFalse(isValidPersonName(" Galih"))
        assertFalse(isValidPersonName("Galih "))
    }

    @Test
    fun length_boundaries_are_enforced() {
        assertFalse(isValidPersonName("A"))
        assertFalse(isValidPersonName("A".repeat(31)))
    }
}

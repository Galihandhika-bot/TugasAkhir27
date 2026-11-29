package com.example.ukomp.ui.screens

/** Everything the room detail screen needs to render, independent from the app state object. */
data class RoomDetailView(
    val id: Int,
    val name: String,
    val type: String,
    val price: Int,
    val remaining: Int? = null,
    val photoUrls: List<String> = emptyList()
)

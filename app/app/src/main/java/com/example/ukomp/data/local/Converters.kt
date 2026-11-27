package com.example.ukomp.data.local

import androidx.room.TypeConverter
import com.google.gson.Gson

class Converters {
    @TypeConverter fun fromIntList(value: List<Int>): String = Gson().toJson(value)
    @TypeConverter fun toIntList(value: String): List<Int> = runCatching { Gson().fromJson(value, Array<Int>::class.java).toList() }.getOrDefault(emptyList())
}

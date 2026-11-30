package com.example.ukomp.data.local

import androidx.room.Dao
import androidx.room.Database
import androidx.room.Entity
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.PrimaryKey
import androidx.room.Query
import androidx.room.RoomDatabase
import androidx.room.migration.Migration
import androidx.room.TypeConverters
import androidx.sqlite.db.SupportSQLiteDatabase
import kotlinx.coroutines.flow.Flow

@Entity(tableName = "profiles")
data class ProfileEntity(@PrimaryKey val userId: Int, val email: String, val name: String, val cachedAt: Long = System.currentTimeMillis())
@Entity(tableName = "operating_hours")
data class OperatingHourEntity(@PrimaryKey val dayOfWeek: Int, val openTime: String?, val closeTime: String?, val isOpen: Boolean, val cachedAt: Long = System.currentTimeMillis(), val branchId: Int = 0)
@Entity(tableName = "rooms")
data class RoomEntity(@PrimaryKey val id: Int, val name: String, val type: String, val pricePerHour: Int, val status: String, val isClosed: Boolean, val cachedAt: Long = System.currentTimeMillis(), val branchId: Int = 0)
@Entity(tableName = "fnb_items")
data class FnbEntity(@PrimaryKey val id: Int, val categoryId: Int, val categoryName: String, val name: String, val price: Int, val isAvailable: Boolean, val cachedAt: Long = System.currentTimeMillis(), val branchId: Int = 0)
@Entity(tableName = "bundles")
data class BundleEntity(@PrimaryKey val id: Int, val name: String, val description: String, val price: Int, val roomType: String, val durationHours: Int, val isActive: Boolean, val cachedAt: Long = System.currentTimeMillis(), val branchId: Int = 0)
@Entity(tableName = "pending_sync")
data class PendingSyncEntity(@PrimaryKey val operationId: String, val userId: Int, val kind: String, val bookingId: Int, val payloadJson: String, val createdAt: Long = System.currentTimeMillis(), val lastError: String? = null)

@Entity(tableName = "booking_drafts")
data class BookingDraftEntity(@PrimaryKey val requestId: String, val userId: Int, val payloadJson: String, val createdAt: Long = System.currentTimeMillis())

@Entity(tableName = "bookings", primaryKeys = ["userId", "id"])
data class BookingEntity(val userId: Int, val id: Int, val bookingCode: String, val roomId: Int?, val roomName: String, val bookingDate: String, val startTime: String, val endTime: String, val durationHours: Int, val roomPricePerHour: Int, val totalAmount: Int, val bookingStatus: String, val paymentStatus: String, val paymentMethod: String, val ticketStatus: String, val fnbSubtotal: Int, val bundlePrice: Int, val bundleName: String, val cachedAt: Long = System.currentTimeMillis(), val updatedAt: String? = null, val itemsJson: String = "", val branchName: String = "", val branchId: Int = 0)
@Entity(tableName = "transactions", primaryKeys = ["userId", "id"])
data class TransactionEntity(
    val userId: Int,
    val id: Int,
    val bookingId: Int,
    val paymentStatus: String,
    val paymentMethod: String,
    val amount: Int,
    val paidAt: String?,
    val midtransTransactionId: String? = null,
    val midtransOrderId: String? = null,
    val snapToken: String? = null,
    val midtransRedirectUrl: String? = null,
    val cachedAt: Long = System.currentTimeMillis()
)
@Entity(tableName = "tickets", primaryKeys = ["userId", "id"])
data class TicketEntity(val userId: Int, val id: Int, val bookingId: Int, val status: String, val checkedInAt: String?, val checkedOutAt: String?, val cachedAt: Long = System.currentTimeMillis())

@Dao
interface BookPlayDao {
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putBookingDraft(draft: BookingDraftEntity)
    @Query("SELECT * FROM booking_drafts WHERE userId = :userId ORDER BY createdAt") suspend fun getBookingDrafts(userId: Int): List<BookingDraftEntity>
    @Query("SELECT * FROM booking_drafts WHERE requestId = :requestId LIMIT 1") suspend fun getBookingDraft(requestId: String): BookingDraftEntity?
    @Query("DELETE FROM booking_drafts WHERE requestId = :requestId") suspend fun removeBookingDraft(requestId: String)
    @Query("SELECT * FROM booking_drafts WHERE userId = :userId ORDER BY createdAt DESC") fun observeBookingDrafts(userId: Int): Flow<List<BookingDraftEntity>>
    @Query("SELECT COUNT(*) FROM booking_drafts WHERE userId = :userId") suspend fun bookingDraftCount(userId: Int): Int
    @Query("SELECT * FROM pending_sync WHERE userId = :userId ORDER BY createdAt") fun observePendingSync(userId: Int): Flow<List<PendingSyncEntity>>
    @Query("SELECT * FROM pending_sync WHERE userId = :userId ORDER BY createdAt") suspend fun getPendingSync(userId: Int): List<PendingSyncEntity>
    @Insert(onConflict = OnConflictStrategy.IGNORE) suspend fun enqueueSync(item: PendingSyncEntity): Long
    @Query("DELETE FROM pending_sync WHERE operationId = :operationId") suspend fun removeSync(operationId: String)
    @Query("UPDATE pending_sync SET lastError = :error WHERE operationId = :operationId") suspend fun setSyncError(operationId: String, error: String)
    @Query("SELECT * FROM profiles WHERE userId = :userId LIMIT 1") fun observeProfile(userId: Int): Flow<ProfileEntity?>
    @Query("SELECT * FROM profiles WHERE userId = :userId LIMIT 1") suspend fun getProfile(userId: Int): ProfileEntity?
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putProfile(value: ProfileEntity)
    @Query("DELETE FROM profiles WHERE userId = :userId") suspend fun clearProfile(userId: Int)
    @Query("DELETE FROM pending_sync WHERE userId = :userId") suspend fun clearPendingSync(userId: Int)
    @Query("DELETE FROM booking_drafts WHERE userId = :userId") suspend fun clearBookingDrafts(userId: Int)
    @Query("SELECT * FROM operating_hours ORDER BY dayOfWeek") fun observeOperatingHours(): Flow<List<OperatingHourEntity>>
    @Query("SELECT COUNT(*) FROM operating_hours") suspend fun operatingHourCount(): Int
    @Query("DELETE FROM operating_hours") suspend fun clearOperatingHours()
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putOperatingHours(values: List<OperatingHourEntity>)
    @Query("SELECT * FROM rooms ORDER BY type, name") fun observeRooms(): Flow<List<RoomEntity>>
    @Query("SELECT COUNT(*) FROM rooms") suspend fun roomCount(): Int
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putRooms(values: List<RoomEntity>)
    @Query("DELETE FROM rooms") suspend fun clearRooms()
    @Query("DELETE FROM rooms WHERE id NOT IN (:ids)") suspend fun deleteRoomsNotIn(ids: List<Int>)
    @Query("SELECT * FROM fnb_items ORDER BY categoryName, name") fun observeFnb(): Flow<List<FnbEntity>>
    @Query("SELECT COUNT(*) FROM fnb_items") suspend fun fnbCount(): Int
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putFnb(values: List<FnbEntity>)
    @Query("DELETE FROM fnb_items") suspend fun clearFnb()
    @Query("DELETE FROM fnb_items WHERE id NOT IN (:ids)") suspend fun deleteFnbNotIn(ids: List<Int>)
    @Query("SELECT * FROM bundles ORDER BY name") fun observeBundles(): Flow<List<BundleEntity>>
    @Query("SELECT COUNT(*) FROM bundles") suspend fun bundleCount(): Int
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putBundles(values: List<BundleEntity>)
    @Query("DELETE FROM bundles") suspend fun clearBundles()
    @Query("DELETE FROM bundles WHERE id NOT IN (:ids)") suspend fun deleteBundlesNotIn(ids: List<Int>)
    @Query("SELECT * FROM bookings WHERE userId = :userId ORDER BY bookingDate DESC, startTime DESC") fun observeBookings(userId: Int): Flow<List<BookingEntity>>
    @Query("SELECT COUNT(*) FROM bookings WHERE userId = :userId") suspend fun bookingCount(userId: Int): Int
    @Query("SELECT * FROM bookings WHERE userId = :userId AND id = :id LIMIT 1") suspend fun getBooking(userId: Int, id: Int): BookingEntity?
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putBookings(values: List<BookingEntity>)
    @Query("DELETE FROM bookings WHERE userId = :userId") suspend fun clearBookings(userId: Int)
    @Query("DELETE FROM bookings WHERE userId = :userId AND id NOT IN (:ids)") suspend fun deleteBookingsNotIn(userId: Int, ids: List<Int>)
    @Query("SELECT * FROM transactions WHERE userId = :userId ORDER BY id DESC") fun observeTransactions(userId: Int): Flow<List<TransactionEntity>>
    @Query("SELECT COUNT(*) FROM transactions WHERE userId = :userId") suspend fun transactionCount(userId: Int): Int
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putTransactions(values: List<TransactionEntity>)
    @Query("DELETE FROM transactions WHERE userId = :userId") suspend fun clearTransactions(userId: Int)
    @Query("DELETE FROM transactions WHERE userId = :userId AND id NOT IN (:ids)") suspend fun deleteTransactionsNotIn(userId: Int, ids: List<Int>)
    @Query("SELECT * FROM tickets WHERE userId = :userId ORDER BY id DESC") fun observeTickets(userId: Int): Flow<List<TicketEntity>>
    @Query("SELECT COUNT(*) FROM tickets WHERE userId = :userId") suspend fun ticketCount(userId: Int): Int
    @Insert(onConflict = OnConflictStrategy.REPLACE) suspend fun putTickets(values: List<TicketEntity>)
    @Query("DELETE FROM tickets WHERE userId = :userId") suspend fun clearTickets(userId: Int)
    @Query("DELETE FROM tickets WHERE userId = :userId AND id NOT IN (:ids)") suspend fun deleteTicketsNotIn(userId: Int, ids: List<Int>)
}

@Database(entities = [ProfileEntity::class, OperatingHourEntity::class, RoomEntity::class, FnbEntity::class, BundleEntity::class, BookingEntity::class, TransactionEntity::class, TicketEntity::class, PendingSyncEntity::class, BookingDraftEntity::class], version = 9, exportSchema = true)
@TypeConverters(Converters::class)
abstract class BookPlayDatabase : RoomDatabase() {
    abstract fun bookPlayDao(): BookPlayDao
    companion object {
        private val MIGRATION_1_2 = object : Migration(1, 2) {
            override fun migrate(db: SupportSQLiteDatabase) {
                db.execSQL("CREATE TABLE IF NOT EXISTS operating_hours (dayOfWeek INTEGER NOT NULL PRIMARY KEY, openTime TEXT, closeTime TEXT, isOpen INTEGER NOT NULL, cachedAt INTEGER NOT NULL)")
            }
        }
        private val MIGRATION_2_3 = object : Migration(2, 3) {
            override fun migrate(db: SupportSQLiteDatabase) { }
        }
        private val MIGRATION_3_4 = object : Migration(3, 4) {
            override fun migrate(db: SupportSQLiteDatabase) {
                db.execSQL("CREATE TABLE IF NOT EXISTS pending_sync (operationId TEXT NOT NULL PRIMARY KEY, userId INTEGER NOT NULL, kind TEXT NOT NULL, bookingId INTEGER NOT NULL, payloadJson TEXT NOT NULL, createdAt INTEGER NOT NULL, lastError TEXT)")
            }
        }
        private val MIGRATION_4_5 = object : Migration(4, 5) {
            override fun migrate(db: SupportSQLiteDatabase) {
                db.execSQL("CREATE TABLE IF NOT EXISTS booking_drafts (requestId TEXT NOT NULL PRIMARY KEY, userId INTEGER NOT NULL, payloadJson TEXT NOT NULL, createdAt INTEGER NOT NULL)")
            }
        }
        private val MIGRATION_5_6 = object : Migration(5, 6) {
            override fun migrate(db: SupportSQLiteDatabase) {
                db.execSQL("ALTER TABLE bookings ADD COLUMN updatedAt TEXT")
            }
        }
        private val MIGRATION_6_7 = object : Migration(6, 7) {
            override fun migrate(db: SupportSQLiteDatabase) {
                db.execSQL("ALTER TABLE transactions ADD COLUMN midtransTransactionId TEXT")
                db.execSQL("ALTER TABLE transactions ADD COLUMN midtransOrderId TEXT")
                db.execSQL("ALTER TABLE transactions ADD COLUMN snapToken TEXT")
                db.execSQL("ALTER TABLE transactions ADD COLUMN midtransRedirectUrl TEXT")
            }
        }
        private val MIGRATION_8_9 = object : Migration(8, 9) {
            override fun migrate(db: SupportSQLiteDatabase) {
                db.execSQL("ALTER TABLE operating_hours ADD COLUMN branchId INTEGER NOT NULL DEFAULT 0")
                db.execSQL("ALTER TABLE rooms ADD COLUMN branchId INTEGER NOT NULL DEFAULT 0")
                db.execSQL("ALTER TABLE fnb_items ADD COLUMN branchId INTEGER NOT NULL DEFAULT 0")
                db.execSQL("ALTER TABLE bundles ADD COLUMN branchId INTEGER NOT NULL DEFAULT 0")
                db.execSQL("ALTER TABLE bookings ADD COLUMN branchName TEXT NOT NULL DEFAULT ''")
                db.execSQL("ALTER TABLE bookings ADD COLUMN branchId INTEGER NOT NULL DEFAULT 0")
            }
        }

        private val MIGRATION_7_8 = object : Migration(7, 8) {
            override fun migrate(db: SupportSQLiteDatabase) {
                db.execSQL("ALTER TABLE bookings ADD COLUMN itemsJson TEXT NOT NULL DEFAULT ''")
            }
        }
        @Volatile private var instance: BookPlayDatabase? = null
        fun get(context: android.content.Context): BookPlayDatabase = instance ?: synchronized(this) {
            instance ?: androidx.room.Room.databaseBuilder(context.applicationContext, BookPlayDatabase::class.java, "bookplay-local.db")
                .addMigrations(MIGRATION_1_2, MIGRATION_2_3, MIGRATION_3_4, MIGRATION_4_5, MIGRATION_5_6, MIGRATION_6_7, MIGRATION_7_8, MIGRATION_8_9)
                .build().also { instance = it }
        }
    }
}

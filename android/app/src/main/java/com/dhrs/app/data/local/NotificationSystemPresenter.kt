package com.dhrs.app.data.local

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import com.dhrs.app.MainActivity
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.NotificationResponse

class NotificationSystemPresenter(private val context: Context) {
    companion object {
        private const val CHANNEL_ID = "dhrs_notifications"
        private const val PREFS = "notification_panel_prefs"
        private const val SHOWN_IDS = "shown_notification_ids"
    }

    fun showUnread(notifications: List<NotificationResponse>) {
        if (!canPostNotifications()) return

        createChannel()
        val preferences = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        val shownIds = preferences.getStringSet(SHOWN_IDS, emptySet()).orEmpty().toMutableSet()
        val pendingIntent = PendingIntent.getActivity(
            context,
            0,
            Intent(context, MainActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
            },
            PendingIntent.FLAG_UPDATE_CURRENT or immutablePendingIntentFlag()
        )

        notifications
            .filter { it.readAt.isNullOrBlank() && it.id !in shownIds }
            .forEach { notification ->
                NotificationManagerCompat.from(context).notify(
                    notification.id.hashCode(),
                    NotificationCompat.Builder(context, CHANNEL_ID)
                        .setSmallIcon(R.drawable.ic_launcher_foreground)
                        .setContentTitle(context.getString(R.string.app_name))
                        .setContentText(notification.message)
                        .setStyle(NotificationCompat.BigTextStyle().bigText(notification.message))
                        .setPriority(NotificationCompat.PRIORITY_DEFAULT)
                        .setAutoCancel(true)
                        .setContentIntent(pendingIntent)
                        .build()
                )
                shownIds += notification.id
            }

        preferences.edit()
            .putStringSet(SHOWN_IDS, shownIds.toList().takeLast(200).toSet())
            .apply()
    }

    private fun canPostNotifications(): Boolean {
        if (!NotificationManagerCompat.from(context).areNotificationsEnabled()) return false

        return Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU ||
            ContextCompat.checkSelfPermission(
                context,
                "android.permission.POST_NOTIFICATIONS"
            ) == PackageManager.PERMISSION_GRANTED
    }

    private fun createChannel() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return

        val channel = NotificationChannel(
            CHANNEL_ID,
            context.getString(R.string.notifications),
            NotificationManager.IMPORTANCE_DEFAULT
        )
        context.getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
    }

    private fun immutablePendingIntentFlag(): Int {
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            PendingIntent.FLAG_IMMUTABLE
        } else {
            0
        }
    }
}

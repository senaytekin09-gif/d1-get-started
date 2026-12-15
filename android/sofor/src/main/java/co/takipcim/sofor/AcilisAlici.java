package co.takipcim.sofor;

import android.Manifest;
import android.app.Notification;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Build;

/**
 * Telefon yeniden açıldığında (veya uygulama güncellendiğinde) yarım kalan seferi ele alır.
 * Eski Android'lerde seferi kendiliğinden sürdürür; yenilerde Android buna izin vermediği için
 * şoföre "seferiniz yarım kaldı, dokunun" bildirimi gösterir.
 */
public class AcilisAlici extends BroadcastReceiver {
    static final int BILDIRIM = 8;

    @Override
    public void onReceive(Context c, Intent i) {
        String a = i.getAction();
        if (!Intent.ACTION_BOOT_COMPLETED.equals(a) && !Intent.ACTION_MY_PACKAGE_REPLACED.equals(a)) return;
        if (Api.token(c) == null || !Api.aktif(c) || KonumServisi.calisiyor) return;
        boolean izin = c.checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED;
        if (izin && Build.VERSION.SDK_INT < 30) {
            try { KonumServisi.baslat(c); return; } catch (Exception ignored) {}
        }
        hatirlat(c);
    }

    @SuppressWarnings("deprecation")
    static void hatirlat(Context c) {
        KonumServisi.kanallariKur(c);
        Intent ac = new Intent(c, MainActivity.class).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        PendingIntent pi = PendingIntent.getActivity(c, 1, ac, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        Notification.Builder b = Build.VERSION.SDK_INT >= 26 ? new Notification.Builder(c, KonumServisi.KANAL_UYARI) : new Notification.Builder(c);
        Notification n = b.setSmallIcon(R.drawable.ic_bildirim)
                .setContentTitle("Seferiniz yarım kaldı")
                .setContentText("Konum gönderimi durdu. Devam etmek için dokunun.")
                .setContentIntent(pi)
                .setAutoCancel(true)
                .build();
        try { c.getSystemService(NotificationManager.class).notify(BILDIRIM, n); } catch (Exception ignored) {}
    }
}

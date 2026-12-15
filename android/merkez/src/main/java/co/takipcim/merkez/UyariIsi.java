package co.takipcim.merkez;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.job.JobInfo;
import android.app.job.JobParameters;
import android.app.job.JobScheduler;
import android.app.job.JobService;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.os.Build;
import android.webkit.CookieManager;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;

/**
 * Uygulama kapalıyken de yaklaşık 15 dakikada bir sitedeki yeni uyarılara bakar
 * (hız, uzun duraklama, sinyal kesildi, bölgeye giriş/çıkış) ve telefona bildirim gösterir.
 * Sitedeki oturumu kullanır; çıkış yapılmışsa sessizce bekler.
 */
public class UyariIsi extends JobService {
    static final int IS_NO = 41;
    static final String KANAL = "uyarilar";
    static final int BILDIRIM = 9;

    static SharedPreferences p(Context c) { return c.getSharedPreferences("merkez", Context.MODE_PRIVATE); }
    static boolean acik(Context c) { return p(c).getBoolean("bildirim", true); }

    /** İşi planla (uygulama her açıldığında çağrılır; zaten planlıysa dokunmaz) */
    static void planla(Context c) {
        JobScheduler js = c.getSystemService(JobScheduler.class);
        if (js == null) return;
        if (!acik(c)) { js.cancel(IS_NO); return; }
        if (js.getPendingJob(IS_NO) != null) return;
        JobInfo j = new JobInfo.Builder(IS_NO, new ComponentName(c, UyariIsi.class))
                .setRequiredNetworkType(JobInfo.NETWORK_TYPE_ANY)
                .setPeriodic(15 * 60 * 1000L)
                .setPersisted(true)
                .build();
        try { js.schedule(j); } catch (Exception ignored) {}
    }

    static void kanalKur(Context c) {
        if (Build.VERSION.SDK_INT < 26) return;
        NotificationManager nm = c.getSystemService(NotificationManager.class);
        if (nm.getNotificationChannel(KANAL) == null) {
            NotificationChannel k = new NotificationChannel(KANAL, "Araç uyarıları", NotificationManager.IMPORTANCE_DEFAULT);
            k.setDescription("Hız, uzun duraklama, sinyal kesilmesi ve bölge uyarıları");
            nm.createNotificationChannel(k);
        }
    }

    @Override
    public boolean onStartJob(JobParameters prm) {
        new Thread(() -> {
            try { kontrol(getApplicationContext()); } catch (Exception ignored) {}
            jobFinished(prm, false);
        }).start();
        return true;
    }

    @Override public boolean onStopJob(JobParameters prm) { return true; }

    /** Sitede yeni uyarı var mı bak; varsa bildirim göster */
    static void kontrol(Context c) throws Exception {
        if (!acik(c)) return;
        String cerez = CookieManager.getInstance().getCookie(MainActivity.SITE);
        if (cerez == null || !cerez.contains("takipcim=")) return;   // giriş yapılmamış
        long son = p(c).getLong("son_uyari", -1);
        HttpURLConnection h = (HttpURLConnection) new URL(MainActivity.SITE + "api.php?a=events_poll&after=" + son).openConnection();
        h.setConnectTimeout(15000); h.setReadTimeout(20000);
        h.setRequestProperty("Cookie", cerez);
        int kod = h.getResponseCode();
        if (kod != 200) { h.disconnect(); return; }
        JSONObject j = new JSONObject(oku(h.getInputStream()));
        h.disconnect();
        JSONObject ev = j.optJSONObject("ev");
        if (ev == null) return;
        long last = ev.optLong("last", 0);
        if (son < 0 || last < son) { p(c).edit().putLong("son_uyari", last).apply(); return; } // ilk kez: sadece işaretle
        JSONArray yeni = ev.optJSONArray("new");
        p(c).edit().putLong("son_uyari", last).apply();
        if (yeni == null || yeni.length() == 0) return;
        bildir(c, yeni);
    }

    static String metin(JSONObject e) {
        String kim = e.optString("plate");
        if (kim.isEmpty()) kim = e.optString("driver");
        else if (!e.optString("driver").isEmpty()) kim += " (" + e.optString("driver") + ")";
        String saat = new SimpleDateFormat("HH:mm", Locale.getDefault()).format(new Date(e.optLong("ts") * 1000));
        String ne;
        switch (e.optString("type")) {
            case "speed": ne = "hız sınırını aştı" + (e.isNull("value") ? "" : " · " + Math.round(e.optDouble("value")) + " km/s"); break;
            case "stop": ne = "uzun süredir duruyor" + (e.isNull("value") ? "" : " · " + Math.round(e.optDouble("value")) + " dk"); break;
            case "nosignal": ne = "sinyal kesildi"; break;
            case "zone_in": ne = e.optString("zone") + " bölgesine girdi"; break;
            case "zone_out": ne = e.optString("zone") + " bölgesinden çıktı"; break;
            default: ne = e.optString("type");
        }
        return saat + " · " + kim + " " + ne;
    }

    @SuppressWarnings("deprecation")
    static void bildir(Context c, JSONArray yeni) {
        kanalKur(c);
        Intent ac = new Intent(c, MainActivity.class).putExtra("ac", "events")
                .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        PendingIntent pi = PendingIntent.getActivity(c, 2, ac, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        int n = yeni.length();
        String ilk = metin(yeni.optJSONObject(0));
        Notification.InboxStyle st = new Notification.InboxStyle();
        for (int i = 0; i < Math.min(n, 6); i++) st.addLine(metin(yeni.optJSONObject(i)));
        if (n > 6) st.setSummaryText("+" + (n - 6) + " uyarı daha");
        Notification.Builder b = Build.VERSION.SDK_INT >= 26 ? new Notification.Builder(c, KANAL) : new Notification.Builder(c);
        b.setSmallIcon(R.drawable.ic_bildirim)
                .setContentTitle(n == 1 ? "Yeni uyarı" : n + " yeni uyarı")
                .setContentText(ilk)
                .setStyle(st)
                .setContentIntent(pi)
                .setAutoCancel(true);
        try { c.getSystemService(NotificationManager.class).notify(BILDIRIM, b.build()); } catch (Exception ignored) {}
    }

    static String oku(InputStream in) throws Exception {
        ByteArrayOutputStream b = new ByteArrayOutputStream();
        byte[] t = new byte[4096]; int k;
        while ((k = in.read(t)) > 0) b.write(t, 0, k);
        in.close();
        return b.toString("UTF-8");
    }
}

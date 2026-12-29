package co.takipcim.sofor;

import android.annotation.SuppressLint;
import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.pm.ServiceInfo;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.PowerManager;
import android.os.VibrationEffect;
import android.os.Vibrator;

import org.json.JSONObject;

import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * Sefer boyunca çalışan ön plan servisi. Telefon kilitliyken de GPS konumunu alır,
 * araç giderken 15 saniyede, dururken dakikada bir sunucuya gönderir;
 * internet yoksa biriktirip sonra gönderir. Hız sınırı aşılınca telefonu titretir.
 */
public class KonumServisi extends Service implements LocationListener {
    static final String KANAL = "sefer";
    static final String KANAL_UYARI = "uyari";
    static final int BILDIRIM = 7;
    static final int BILDIRIM_BITTI = 9;
    static final long ARALIK_MS = 15000;          // araç giderken
    static final long DURURKEN_MS = 60000;        // araç dururken
    static final float DURUYOR_MS = 1.5f;         // m/s (yaklaşık 5 km/s altı "duruyor")

    // ekrandaki durum yazısı için
    static volatile boolean calisiyor = false;
    static volatile String durum = "Sefer başlamadı";
    static volatile String ayrinti = "Konum gönderilmiyor.";
    static volatile int hizKmh = -1;              // son ölçülen hız (km/s), bilinmiyorsa -1
    static volatile boolean hizAsildi = false;    // şu an hız sınırının üstünde mi
    static volatile long seferBasi = 0;           // bu seferin başladığı an

    /** Son sefer merkezden mi bitirildi (şoföre açıkça söylenir) */
    static volatile boolean merkezBitirdi = false;

    private volatile boolean kapandi = false;     // bu servis örneği kapandı mı
    private LocationManager lm;
    private PowerManager.WakeLock kilit;
    private final Handler h = new Handler(Looper.getMainLooper());
    private final ExecutorService ag = Executors.newSingleThreadExecutor();
    private volatile Location son;
    private long sonGpsZamani = 0;
    private long sonKuyrukZamani = 0;
    private Location sonKuyrukKonumu;
    private int asimSayisi = 0;
    private long sonTitresim = 0;
    private String sonBildirimMetni = "";

    static void baslat(Context c) {
        Intent i = new Intent(c, KonumServisi.class);
        if (Build.VERSION.SDK_INT >= 26) c.startForegroundService(i); else c.startService(i);
    }

    static void durdur(Context c) {
        c.stopService(new Intent(c, KonumServisi.class));
    }

    static void kanallariKur(Context c) {
        if (Build.VERSION.SDK_INT < 26) return;
        NotificationManager nm = c.getSystemService(NotificationManager.class);
        if (nm.getNotificationChannel(KANAL) == null) {
            NotificationChannel k = new NotificationChannel(KANAL, "Sefer takibi", NotificationManager.IMPORTANCE_LOW);
            k.setDescription("Sefer sırasında konum gönderildiğini gösterir");
            nm.createNotificationChannel(k);
        }
        if (nm.getNotificationChannel(KANAL_UYARI) == null) {
            NotificationChannel k = new NotificationChannel(KANAL_UYARI, "Hatırlatmalar", NotificationManager.IMPORTANCE_HIGH);
            k.setDescription("Telefon yeniden açıldığında yarım kalan sefer hatırlatması");
            nm.createNotificationChannel(k);
        }
    }

    @Override
    public void onCreate() {
        super.onCreate();
        kanallariKur(this);
    }

    @SuppressLint("MissingPermission")
    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        Notification n = bildirim("Sefer devam ediyor · konum gönderiliyor");
        try {
            if (Build.VERSION.SDK_INT >= 29) startForeground(BILDIRIM, n, ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION);
            else startForeground(BILDIRIM, n);
        } catch (Exception e) {
            // Android izin vermedi (ör. uygulama arka plandayken başlatılmaya çalışıldı)
            durum = "Sefer başlatılamadı";
            ayrinti = "Uygulamayı açıp “Sefere başla”ya dokunun.";
            stopSelf();
            return START_NOT_STICKY;
        }

        if (Api.token(this) == null) { stopSelf(); return START_NOT_STICKY; }
        if (calisiyor) return START_STICKY;
        calisiyor = true;
        merkezBitirdi = false;
        try { getSystemService(NotificationManager.class).cancel(BILDIRIM_BITTI); } catch (Exception ignored) {}
        Api.aktif(this, true);
        long bas = Api.p(this).getLong("sefer_basi", 0);
        if (bas == 0) { bas = System.currentTimeMillis(); Api.p(this).edit().putLong("sefer_basi", bas).apply(); }
        seferBasi = bas;
        durum = "Konum aranıyor…";
        ayrinti = "GPS sinyali bekleniyor.";
        hizKmh = -1; hizAsildi = false; asimSayisi = 0;

        PowerManager pm = (PowerManager) getSystemService(POWER_SERVICE);
        kilit = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "takipcim:sefer");
        kilit.acquire();

        lm = (LocationManager) getSystemService(LOCATION_SERVICE);
        try {
            if (lm.isProviderEnabled(LocationManager.GPS_PROVIDER))
                lm.requestLocationUpdates(LocationManager.GPS_PROVIDER, 5000, 0, this, Looper.getMainLooper());
            if (lm.isProviderEnabled(LocationManager.NETWORK_PROVIDER))
                lm.requestLocationUpdates(LocationManager.NETWORK_PROVIDER, 10000, 0, this, Looper.getMainLooper());
            Location l = lm.getLastKnownLocation(LocationManager.GPS_PROVIDER);
            if (l != null && System.currentTimeMillis() - l.getTime() < 120000) son = l;
        } catch (SecurityException e) {
            durum = "Konum izni yok";
            ayrinti = "Ayarlardan Takipçim'e konum izni verin.";
            stopSelf();
            return START_NOT_STICKY;
        }

        final JSONObject g = new JSONObject();
        try { g.put("token", Api.token(this)); g.put("active", 1); } catch (Exception ignored) {}
        ag.execute(() -> Api.post("d_status", g));
        h.postDelayed(tik, 3000);
        return START_STICKY;
    }

    private final Runnable tik = new Runnable() {
        @Override public void run() {
            Location l = son;
            if (l != null) {
                long simdi = System.currentTimeMillis();
                boolean duruyor = (l.hasSpeed() && l.getSpeed() < DURUYOR_MS)
                        && (sonKuyrukKonumu == null || l.distanceTo(sonKuyrukKonumu) < 30);
                // araç dururken her 15 saniyede değil, dakikada bir konum kaydet (pil ve internet tasarrufu)
                if (!duruyor || simdi - sonKuyrukZamani >= DURURKEN_MS - 1000) {
                    try {
                        JSONObject p = new JSONObject();
                        p.put("lat", l.getLatitude());
                        p.put("lng", l.getLongitude());
                        p.put("acc", Math.round(l.getAccuracy()));
                        if (l.hasSpeed()) p.put("speed", l.getSpeed());
                        p.put("ts", simdi / 1000);
                        Kuyruk.al(KonumServisi.this).ekle(p); // hemen telefona yazılır, kapanırsa da kaybolmaz
                        sonKuyrukZamani = simdi;
                        sonKuyrukKonumu = l;
                    } catch (Exception ignored) {}
                    gonder();
                }
                if (simdi - l.getTime() > 60000 && simdi - sonGpsZamani > 60000) {
                    durum = "GPS sinyali zayıf";
                    ayrinti = "Bir dakikadır yeni konum alınamadı. Açık alanda düzelir.";
                }
            } else if (lm != null && !lm.isProviderEnabled(LocationManager.GPS_PROVIDER)) {
                durum = "GPS kapalı";
                ayrinti = "Telefonun konum (GPS) ayarını açın.";
            }
            bildirimiGuncelle();
            if (calisiyor) h.postDelayed(this, ARALIK_MS);
        }
    };

    private void gonder() {
        if (kapandi) return;
        final Context c = this;
        ag.execute(() -> {
            Kuyruk kq = Kuyruk.al(c);
            Kuyruk.Parca parca = kq.ilkler(200); // tek seferde en fazla 200 konum (sunucu sınırı)
            if (parca.noktalar.length() == 0) return;
            JSONObject g = new JSONObject();
            try { g.put("token", Api.token(c)); g.put("points", parca.noktalar); } catch (Exception ignored) {}
            Api.Sonuc s = Api.post("d_ping", g);
            if (s.ok()) {
                // yalnızca gönderilenler silinir; bu arada eklenenler sırada kalır
                kq.gonderildi(parca);
                // Merkez seferi bitirdiyse uygulamada da seferi kapat
                if ("stop".equals(s.json.optString("cmd"))) {
                    h.post(() -> {
                        if (kapandi) return; // şoför aynı anda kendisi bitirdiyse
                        merkezBitirdi = true;
                        Api.aktif(c, false);
                        merkezBitirdiBildir();
                        stopSelf();
                    });
                    return;
                }
                int kalan = kq.sayi();
                Location l = son;
                String saat = new SimpleDateFormat("HH:mm", Locale.getDefault()).format(new Date());
                durum = "Konum gönderiliyor";
                ayrinti = "Son gönderim " + saat + (l != null ? " · ±" + Math.round(l.getAccuracy()) + " m" : "")
                        + (kalan > 0 ? " · " + kalan + " konum sırada" : "");
                if (kalan > 0) h.post(this::gonder);
            } else if (s.kod == 401) {
                durum = "Kayıt iptal edilmiş";
                ayrinti = s.hata();
                h.post(() -> { Api.cikis(c); stopSelf(); });
            } else {
                durum = "İnternet yok";
                ayrinti = kq.sayi() + " konum telefonda bekliyor, bağlantı gelince gönderilecek.";
            }
        });
    }

    @Override
    public void onLocationChanged(Location l) {
        // GPS varken ağ konumunu (daha az hassas) kullanma
        boolean gps = LocationManager.GPS_PROVIDER.equals(l.getProvider());
        if (gps) sonGpsZamani = System.currentTimeMillis();
        else if (System.currentTimeMillis() - sonGpsZamani < 30000) return;
        son = l;
        if (gps && l.hasSpeed()) hizKontrol(Math.round(l.getSpeed() * 3.6f));
    }

    /** Firmanın hız sınırı aşılırsa (art arda 2 ölçüm) telefonu titret */
    private void hizKontrol(int kmh) {
        hizKmh = kmh;
        int sinir = Api.hizSiniri(this);
        if (sinir <= 0) { hizAsildi = false; return; }
        if (kmh > sinir) asimSayisi++; else asimSayisi = 0;
        boolean onceki = hizAsildi;
        hizAsildi = asimSayisi >= 2;
        if (hizAsildi && Api.hizUyarisi(this) && System.currentTimeMillis() - sonTitresim > 30000) {
            sonTitresim = System.currentTimeMillis();
            titret();
        }
        if (onceki != hizAsildi) bildirimiGuncelle();
    }

    @SuppressWarnings("deprecation")
    private void titret() {
        try {
            Vibrator v = (Vibrator) getSystemService(VIBRATOR_SERVICE);
            if (v == null || !v.hasVibrator()) return;
            long[] desen = {0, 400, 200, 400, 200, 400};
            if (Build.VERSION.SDK_INT >= 26) v.vibrate(VibrationEffect.createWaveform(desen, -1));
            else v.vibrate(desen, -1);
        } catch (Exception ignored) {}
    }

    @Override public void onProviderEnabled(String p) {
        if (LocationManager.GPS_PROVIDER.equals(p)) { durum = "Konum aranıyor…"; ayrinti = "GPS yeniden açıldı."; }
    }
    @Override public void onProviderDisabled(String p) {
        if (LocationManager.GPS_PROVIDER.equals(p)) { durum = "GPS kapalı"; ayrinti = "Telefonun konum (GPS) ayarını açın."; bildirimiGuncelle(); }
    }
    @SuppressWarnings("deprecation") // eski Android sürümleri bu metodu zorunlu tutar
    @Override public void onStatusChanged(String p, int s, Bundle b) {}

    private void bildirimiGuncelle() {
        String metin;
        if (hizAsildi) metin = "Hız sınırını aştınız · " + hizKmh + " km/s (sınır " + Api.hizSiniri(this) + ")";
        else if ("GPS kapalı".equals(durum)) metin = "GPS kapalı · telefonun konum ayarını açın";
        else if ("İnternet yok".equals(durum)) metin = "İnternet yok · konumlar telefonda birikiyor";
        else metin = "Sefer devam ediyor · konum gönderiliyor";
        if (metin.equals(sonBildirimMetni)) return;
        sonBildirimMetni = metin;
        try {
            NotificationManager nm = getSystemService(NotificationManager.class);
            nm.notify(BILDIRIM, bildirim(metin));
        } catch (Exception ignored) {}
    }

    @SuppressWarnings("deprecation")
    private Notification bildirim(String metin) {
        Intent ac = new Intent(this, MainActivity.class).addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP);
        PendingIntent pi = PendingIntent.getActivity(this, 0, ac, PendingIntent.FLAG_IMMUTABLE);
        Notification.Builder b = Build.VERSION.SDK_INT >= 26 ? new Notification.Builder(this, KANAL) : new Notification.Builder(this);
        return b.setSmallIcon(R.drawable.ic_bildirim)
                .setContentTitle("Takipçim")
                .setContentText(metin)
                .setContentIntent(pi)
                .setOngoing(true)
                .setOnlyAlertOnce(true)
                .build();
    }

    /** Telefon cebindeyken de şoför seferin merkezden bitirildiğini görsün */
    @SuppressWarnings("deprecation")
    private void merkezBitirdiBildir() {
        Intent ac = new Intent(this, MainActivity.class).addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP);
        PendingIntent pi = PendingIntent.getActivity(this, 2, ac, PendingIntent.FLAG_IMMUTABLE);
        Notification.Builder b = Build.VERSION.SDK_INT >= 26 ? new Notification.Builder(this, KANAL_UYARI) : new Notification.Builder(this);
        Notification n = b.setSmallIcon(R.drawable.ic_bildirim)
                .setContentTitle("Seferi merkez bitirdi")
                .setContentText("Konum gönderimi durdu.")
                .setContentIntent(pi)
                .setAutoCancel(true)
                .build();
        try { getSystemService(NotificationManager.class).notify(BILDIRIM_BITTI, n); } catch (Exception ignored) {}
    }

    @Override
    public void onDestroy() {
        kapandi = true;
        calisiyor = false;
        hizAsildi = false; hizKmh = -1;
        h.removeCallbacks(tik);
        if (lm != null) lm.removeUpdates(this);
        if (kilit != null && kilit.isHeld()) kilit.release();
        final Context c = getApplicationContext();
        final String tk = Api.token(c);
        if (tk != null && !Api.aktif(c)) {
            Api.p(c).edit().remove("sefer_basi").apply();
            seferBasi = 0;
            // sefer elle bitirildi: kalan konumları gönder, merkeze "durdu" bildir
            ag.execute(() -> {
                try {
                    for (int tur = 0; tur < 10; tur++) {
                        Kuyruk kq = Kuyruk.al(c);
                        Kuyruk.Parca parca = kq.ilkler(200);
                        if (parca.noktalar.length() == 0) break;
                        JSONObject g = new JSONObject(); g.put("token", tk); g.put("points", parca.noktalar);
                        if (!Api.post("d_ping", g).ok()) break;
                        kq.gonderildi(parca);
                    }
                    JSONObject s = new JSONObject(); s.put("token", tk); s.put("active", 0);
                    Api.post("d_status", s);
                } catch (Exception ignored) {}
            });
        }
        ag.shutdown();
        durum = "Sefer bitti";
        ayrinti = merkezBitirdi ? "Seferi merkez bitirdi. Konum gönderilmiyor." : "Konum gönderilmiyor.";
        super.onDestroy();
    }

    @Override public IBinder onBind(Intent i) { return null; }
}

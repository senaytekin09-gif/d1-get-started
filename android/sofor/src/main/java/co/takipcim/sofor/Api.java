package co.takipcim.sofor;

import android.content.Context;
import android.content.SharedPreferences;

import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

/** Sunucuyla konuşma ve telefonda saklanan bilgiler. */
final class Api {
    static final String SITE = "https://takipcim.co/";

    static final class Sonuc {
        final int kod; final JSONObject json;
        Sonuc(int kod, JSONObject json) { this.kod = kod; this.json = json; }
        boolean ok() { return kod == 200 && json != null && json.optBoolean("ok"); }
        String hata() {
            if (json != null && json.has("error")) return json.optString("error");
            return kod == 0 ? "İnternet bağlantısı yok." : "Sunucu hatası (" + kod + ").";
        }
    }

    /** Ağ çağrısı: ana iş parçacığında çağırmayın. */
    static Sonuc post(String islem, JSONObject govde) {
        HttpURLConnection c = null;
        try {
            c = (HttpURLConnection) new URL(SITE + "api.php?a=" + islem).openConnection();
            c.setConnectTimeout(15000);
            c.setReadTimeout(20000);
            c.setRequestMethod("POST");
            c.setDoOutput(true);
            c.setRequestProperty("Content-Type", "application/json; charset=utf-8");
            byte[] veri = govde.toString().getBytes(StandardCharsets.UTF_8);
            try (OutputStream o = c.getOutputStream()) { o.write(veri); }
            int kod = c.getResponseCode();
            InputStream in = kod >= 400 ? c.getErrorStream() : c.getInputStream();
            String metin = oku(in);
            JSONObject j = null;
            try { j = new JSONObject(metin); } catch (Exception ignored) {}
            return new Sonuc(kod, j);
        } catch (Exception e) {
            return new Sonuc(0, null);
        } finally {
            if (c != null) c.disconnect();
        }
    }

    private static String oku(InputStream in) throws Exception {
        if (in == null) return "";
        ByteArrayOutputStream b = new ByteArrayOutputStream();
        byte[] tmp = new byte[4096]; int n;
        while ((n = in.read(tmp)) > 0) b.write(tmp, 0, n);
        in.close();
        return b.toString("UTF-8");
    }

    // ---- telefonda saklanan bilgiler ----
    static SharedPreferences p(Context c) { return c.getSharedPreferences("takipcim", Context.MODE_PRIVATE); }
    static String token(Context c) { return p(c).getString("token", null); }
    static boolean aktif(Context c) { return p(c).getBoolean("aktif", false); }
    static void aktif(Context c, boolean v) { p(c).edit().putBoolean("aktif", v).apply(); }

    static int hizSiniri(Context c) { return p(c).getInt("hiz_siniri", 0); }
    static boolean hizUyarisi(Context c) { return p(c).getBoolean("hiz_uyarisi", true); }

    /** Bu uygulamanın sürüm numarası */
    @SuppressWarnings("deprecation")
    static int surum(Context c) {
        try {
            android.content.pm.PackageInfo i = c.getPackageManager().getPackageInfo(c.getPackageName(), 0);
            return android.os.Build.VERSION.SDK_INT >= 28 ? (int) i.getLongVersionCode() : i.versionCode;
        } catch (Exception e) { return 0; }
    }
    static String surumAdi(Context c) {
        try { return c.getPackageManager().getPackageInfo(c.getPackageName(), 0).versionName; } catch (Exception e) { return ""; }
    }

    static void cikis(Context c) { p(c).edit().clear().apply(); Kuyruk.al(c).temizle(); }
}

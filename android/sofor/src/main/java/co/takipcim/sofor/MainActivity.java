package co.takipcim.sofor;

import android.Manifest;
import android.app.Activity;
import android.app.NotificationManager;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.location.LocationManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.os.PowerManager;
import android.provider.Settings;
import android.text.InputType;
import android.view.Gravity;
import android.view.View;
import android.widget.Button;
import android.widget.CompoundButton;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.Switch;
import android.widget.TextView;

import org.json.JSONArray;
import org.json.JSONObject;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;
import java.util.Locale;

public class MainActivity extends Activity {
    static final int MAVI = Color.parseColor("#1240E0"), MUREKKEP = Color.parseColor("#0E1424"),
            GRI = Color.parseColor("#5B6478"), CIZGI = Color.parseColor("#DFE3EC"),
            YESIL = Color.parseColor("#12A150"), KIRMIZI = Color.parseColor("#D4351C"),
            ZEMIN = Color.parseColor("#F4F6FB"), TURUNCU = Color.parseColor("#B45309");
    static final int IZIN = 1;
    static final Locale TR = Locale.forLanguageTag("tr-TR");

    private final Handler h = new Handler(Looper.getMainLooper());
    private TextView durumBaslik, durumAyrinti, mesaj, isim, firma, plaka, arac, hizYazi, hizAlt, seferSure;
    private LinearLayout durumKutu, hizKutu, guncelKutu, komutKutu, bugunKutu, haftaKutu;
    private TextView hizBilgi;
    private Button dugme;
    private long sonOzet = 0, sonKomut = 0;

    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        cubuklar(this, MAVI);
        goster();
    }

    private void goster() {
        if (Api.token(this) == null) kayitEkrani(null); else anaEkran();
    }

    // ---------- yardımcılar ----------
    /** Android 15 ve sonrası uygulamayı ekranın en üstüne kadar çizer; üst/alt çubukların altında yazı kalmasın. */
    @SuppressWarnings("deprecation")
    static void cubuklar(android.app.Activity a, int renk) {
        if (android.os.Build.VERSION.SDK_INT < 35) { a.getWindow().setStatusBarColor(renk); return; }
        android.view.View icerik = a.findViewById(android.R.id.content);
        icerik.setBackgroundColor(renk);
        icerik.setOnApplyWindowInsetsListener((v, ins) -> {
            android.graphics.Insets i = ins.getInsets(android.view.WindowInsets.Type.systemBars()
                    | android.view.WindowInsets.Type.displayCutout() | android.view.WindowInsets.Type.ime());
            v.setPadding(i.left, i.top, i.right, i.bottom);
            return android.view.WindowInsets.CONSUMED;
        });
        icerik.requestApplyInsets();
    }

    private int dp(int v) { return Math.round(v * getResources().getDisplayMetrics().density); }

    private TextView yazi(String s, int boyut, int renk, boolean kalin) {
        TextView t = new TextView(this);
        t.setText(s); t.setTextSize(boyut); t.setTextColor(renk);
        if (kalin) t.setTypeface(Typeface.DEFAULT_BOLD);
        return t;
    }

    private GradientDrawable kutu(int renk, int kenar) {
        GradientDrawable g = new GradientDrawable();
        g.setColor(renk); g.setCornerRadius(dp(12));
        if (kenar != 0) g.setStroke(dp(1), kenar);
        return g;
    }

    private Button buyukDugme(String s, int renk) {
        Button d = new Button(this);
        d.setText(s); d.setAllCaps(false); d.setTextSize(20); d.setTextColor(Color.WHITE);
        d.setTypeface(Typeface.DEFAULT_BOLD); d.setBackground(kutu(renk, 0));
        d.setPadding(0, dp(18), 0, dp(18));
        return d;
    }

    private Button ikinciDugme(String s, int yaziRengi) {
        Button d = new Button(this);
        d.setText(s); d.setAllCaps(false); d.setTextSize(15);
        d.setBackground(kutu(Color.WHITE, CIZGI)); d.setTextColor(yaziRengi);
        return d;
    }

    private EditText alan(String ipucu, int tip) {
        EditText e = new EditText(this);
        e.setHint(ipucu); e.setInputType(tip); e.setTextSize(19); e.setSingleLine(true);
        e.setBackground(kutu(Color.WHITE, CIZGI));
        e.setPadding(dp(14), dp(14), dp(14), dp(14));
        return e;
    }

    private LinearLayout kart() {
        LinearLayout k = new LinearLayout(this);
        k.setOrientation(LinearLayout.VERTICAL);
        k.setBackground(kutu(Color.WHITE, CIZGI));
        k.setPadding(dp(16), dp(14), dp(16), dp(14));
        return k;
    }

    private LinearLayout sayfa(LinearLayout icerik) {
        LinearLayout ust = new LinearLayout(this);
        ust.setOrientation(LinearLayout.VERTICAL);
        ust.setBackgroundColor(ZEMIN);
        LinearLayout bas = new LinearLayout(this);
        bas.setBackgroundColor(MAVI);
        bas.setPadding(dp(20), dp(14), dp(20), dp(14));
        bas.setGravity(Gravity.CENTER_VERTICAL);
        bas.addView(yazi("Takipçim", 24, Color.WHITE, true));
        bas.addView(yazi("  Şoför", 15, Color.parseColor("#C9D4FF"), false), new LinearLayout.LayoutParams(0, -2, 1));
        bas.addView(yazi("v" + Api.surumAdi(this), 12, Color.parseColor("#C9D4FF"), false));
        ust.addView(bas);
        ScrollView sv = new ScrollView(this);
        icerik.setOrientation(LinearLayout.VERTICAL);
        icerik.setPadding(dp(16), dp(16), dp(16), dp(28));
        sv.addView(icerik);
        ust.addView(sv, new LinearLayout.LayoutParams(-1, 0, 1));
        return ust;
    }

    private LinearLayout.LayoutParams bosluk(int ust) {
        LinearLayout.LayoutParams p = new LinearLayout.LayoutParams(-1, -2);
        p.topMargin = dp(ust);
        return p;
    }

    static String sure(long sn) {
        if (sn < 60) return "0 dk";
        long dk = sn / 60, sa = dk / 60;
        return sa > 0 ? sa + " sa " + (dk % 60) + " dk" : dk + " dk";
    }

    static String km(double v) {
        return v >= 100 ? String.format(TR, "%.0f km", v) : String.format(TR, "%.1f km", v);
    }

    // ---------- kayıt ----------
    private void kayitEkrani(String hata) {
        h.removeCallbacks(yenile);
        dugme = null;
        LinearLayout c = new LinearLayout(this);
        c.addView(yazi("Kayıt ol", 22, MUREKKEP, true));
        c.addView(yazi("Yöneticinizin size verdiği 4 haneli kodla bir kez kayıt olursunuz.", 15, GRI, false), bosluk(4));
        c.addView(yazi("Telefon numaranız", 15, MUREKKEP, true), bosluk(20));
        EditText tel = alan("05XX XXX XX XX", InputType.TYPE_CLASS_PHONE);
        c.addView(tel, bosluk(6));
        c.addView(yazi("Kayıt kodu", 15, MUREKKEP, true), bosluk(16));
        EditText kod = alan("1234", InputType.TYPE_CLASS_NUMBER);
        c.addView(kod, bosluk(6));
        Button d = buyukDugme("Kayıt ol", MAVI);
        c.addView(d, bosluk(20));
        mesaj = yazi(hata == null ? "" : hata, 15, KIRMIZI, false);
        c.addView(mesaj, bosluk(10));
        c.addView(yazi("Kayıt olduğunuzda, yalnızca “Sefere başla” dediğiniz sürece konumunuz işvereninizin araç takip sistemine gönderilir. “Seferi bitir” dediğinizde gönderim durur.", 13, GRI, false), bosluk(10));
        d.setOnClickListener(v -> {
            mesaj.setText(""); d.setEnabled(false); d.setText("Bekleyin…");
            final String t = tel.getText().toString(), k = kod.getText().toString().trim();
            new Thread(() -> {
                JSONObject g = new JSONObject();
                try { g.put("phone", t); g.put("code", k); } catch (Exception ignored) {}
                Api.Sonuc s = Api.post("d_register", g);
                runOnUiThread(() -> {
                    d.setEnabled(true); d.setText("Kayıt ol");
                    if (!s.ok()) { mesaj.setText(s.hata()); return; }
                    Api.p(this).edit()
                            .putString("token", s.json.optString("token"))
                            .putString("isim", s.json.optString("name"))
                            .putString("plaka", s.json.optString("plate"))
                            .apply();
                    anaEkran();
                });
            }).start();
        });
        setContentView(sayfa(c));
    }

    // ---------- ana ekran ----------
    private void anaEkran() {
        LinearLayout c = new LinearLayout(this);

        // yeni sürüm uyarısı (sunucu söylerse görünür)
        guncelKutu = new LinearLayout(this);
        guncelKutu.setOrientation(LinearLayout.VERTICAL);
        guncelKutu.setVisibility(View.GONE);
        c.addView(guncelKutu);

        // merkezden "sefer başlat" isteği (sunucu söylerse görünür)
        komutKutu = new LinearLayout(this);
        komutKutu.setOrientation(LinearLayout.VERTICAL);
        komutKutu.setVisibility(View.GONE);
        c.addView(komutKutu);

        // şoför ve araç
        LinearLayout kim = kart();
        LinearLayout satir = new LinearLayout(this);
        satir.setGravity(Gravity.CENTER_VERTICAL);
        LinearLayout sol = new LinearLayout(this);
        sol.setOrientation(LinearLayout.VERTICAL);
        isim = yazi(Api.p(this).getString("isim", ""), 20, MUREKKEP, true);
        firma = yazi(Api.p(this).getString("firma", ""), 13, GRI, false);
        sol.addView(isim); sol.addView(firma);
        satir.addView(sol, new LinearLayout.LayoutParams(0, -2, 1));
        plaka = yazi(Api.p(this).getString("plaka", ""), 17, MUREKKEP, true);
        plaka.setBackground(kutu(Color.WHITE, MUREKKEP));
        plaka.setPadding(dp(10), dp(4), dp(10), dp(4));
        LinearLayout.LayoutParams pp = new LinearLayout.LayoutParams(-2, -2);
        pp.leftMargin = dp(10);
        satir.addView(plaka, pp);
        kim.addView(satir);
        arac = yazi(Api.p(this).getString("arac", ""), 13, GRI, false);
        arac.setGravity(Gravity.END);
        kim.addView(arac);
        c.addView(kim, new LinearLayout.LayoutParams(-1, -2));
        plakaGoster();

        // durum
        durumKutu = new LinearLayout(this);
        durumKutu.setOrientation(LinearLayout.VERTICAL);
        durumKutu.setPadding(dp(18), dp(16), dp(18), dp(16));
        durumBaslik = yazi("", 19, MUREKKEP, true);
        durumAyrinti = yazi("", 14, GRI, false);
        seferSure = yazi("", 14, MUREKKEP, false);
        durumKutu.addView(durumBaslik);
        durumKutu.addView(durumAyrinti);
        durumKutu.addView(seferSure);
        c.addView(durumKutu, bosluk(12));

        // hız göstergesi (sefer sürerken)
        hizKutu = new LinearLayout(this);
        hizKutu.setOrientation(LinearLayout.VERTICAL);
        hizKutu.setGravity(Gravity.CENTER_HORIZONTAL);
        hizKutu.setPadding(dp(16), dp(12), dp(16), dp(12));
        hizYazi = yazi("–", 44, MUREKKEP, true);
        hizYazi.setGravity(Gravity.CENTER);
        hizAlt = yazi("km/s", 14, GRI, false);
        hizAlt.setGravity(Gravity.CENTER);
        hizKutu.addView(hizYazi); hizKutu.addView(hizAlt);
        c.addView(hizKutu, bosluk(12));

        dugme = buyukDugme("Sefere başla", MAVI);
        dugme.setOnClickListener(v -> { if (KonumServisi.calisiyor) seferBitir(); else seferBaslat(); });
        c.addView(dugme, bosluk(14));

        mesaj = yazi("", 15, KIRMIZI, false);
        c.addView(mesaj, bosluk(8));

        // bugün
        bugunKutu = kart();
        bugunKutu.addView(yazi("Bugün", 17, MUREKKEP, true));
        bugunKutu.addView(yazi("Yükleniyor…", 14, GRI, false), bosluk(6));
        c.addView(bugunKutu, bosluk(12));

        // son 7 gün
        haftaKutu = kart();
        haftaKutu.addView(yazi("Son 7 gün", 17, MUREKKEP, true));
        c.addView(haftaKutu, bosluk(12));

        // ayarlar
        LinearLayout ayar = kart();
        ayar.addView(yazi("Hız uyarısı", 17, MUREKKEP, true));
        hizBilgi = yazi("", 14, GRI, false);
        ayar.addView(hizBilgi, bosluk(4));
        Switch sw = new Switch(this);
        sw.setText("Sınırı aşınca telefon titresin");
        sw.setTextSize(15); sw.setTextColor(MUREKKEP);
        sw.setChecked(Api.hizUyarisi(this));
        sw.setOnCheckedChangeListener((CompoundButton bt, boolean on) -> Api.p(this).edit().putBoolean("hiz_uyarisi", on).apply());
        ayar.addView(sw, bosluk(8));
        c.addView(ayar, bosluk(12));
        hizBilgiYaz();

        c.addView(yazi("• Sefer başlayınca telefonu kilitleyebilir, başka uygulama kullanabilirsiniz. Konum arka planda gönderilmeye devam eder.\n• Bildirim çubuğunda “Takipçim” yazısı sefer sürdükçe görünür.\n• İnternet giderse konumlar telefonda birikir (bir haftadan uzun süre, hiçbiri kaybolmaz), bağlantı gelince gönderilir.\n• Telefon kapanıp açılırsa Takipçim size hatırlatır; bildirime dokunup seferi sürdürün.", 14, GRI, false), bosluk(14));

        Button pil = ikinciDugme("Pil tasarrufunu Takipçim için kapat", MAVI);
        pil.setOnClickListener(v -> pilIzniIste(true));
        c.addView(pil, bosluk(14));

        Button cik = ikinciDugme("Bu telefondaki kaydı sil", GRI);
        cik.setOnClickListener(v -> {
            if (KonumServisi.calisiyor) { mesaj.setText("Önce seferi bitirin."); return; }
            if (!"emin".equals(cik.getTag())) { cik.setTag("emin"); cik.setText("Emin misiniz? Tekrar dokunun"); return; }
            Api.aktif(this, false);
            KonumServisi.durdur(this);
            Api.cikis(this);
            kayitEkrani(null);
        });
        c.addView(cik, bosluk(10));

        setContentView(sayfa(c));
        h.removeCallbacks(yenile);
        h.post(yenile);
        bilgileriTazele();
        ozetiTazele();
        komutKontrol();
    }

    private void plakaGoster() {
        plaka.setVisibility(plaka.getText().length() == 0 ? View.GONE : View.VISIBLE);
        arac.setVisibility(arac.getText().length() == 0 ? View.GONE : View.VISIBLE);
        firma.setVisibility(firma.getText().length() == 0 ? View.GONE : View.VISIBLE);
    }

    private void hizBilgiYaz() {
        int s = Api.hizSiniri(this);
        hizBilgi.setText(s > 0 ? "Firmanızın hız sınırı " + s + " km/s. Bu sınırı aşarsanız merkeze uyarı düşer."
                : "Firmanız bir hız sınırı belirlememiş.");
    }

    /** Şoför/araç bilgilerini sunucudan tazele; kayıt iptal edildiyse çıkış yap */
    private void bilgileriTazele() {
        final String tk = Api.token(this);
        new Thread(() -> {
            JSONObject g = new JSONObject();
            try { g.put("token", tk); } catch (Exception ignored) {}
            Api.Sonuc s = Api.post("d_me", g);
            runOnUiThread(() -> {
                if (isFinishing() || dugme == null) return;
                if (s.kod == 401) { Api.aktif(this, false); KonumServisi.durdur(this); Api.cikis(this); kayitEkrani(s.hata()); return; }
                if (!s.ok()) return;
                JSONObject v = s.json.optJSONObject("vehicle");
                String aracYazi = "";
                if (v != null) {
                    aracYazi = (v.optString("brand") + " " + v.optString("model")).trim();
                    if (!v.isNull("year") && v.optInt("year") > 0) aracYazi += (aracYazi.isEmpty() ? "" : " · ") + v.optInt("year");
                }
                Api.p(this).edit()
                        .putString("isim", s.json.optString("name"))
                        .putString("plaka", s.json.optString("plate"))
                        .putString("firma", s.json.optString("company"))
                        .putString("arac", aracYazi)
                        .putInt("hiz_siniri", s.json.optInt("speed_limit", Api.hizSiniri(this)))
                        .apply();
                isim.setText(s.json.optString("name"));
                plaka.setText(s.json.optString("plate"));
                firma.setText(s.json.optString("company"));
                arac.setText(aracYazi);
                plakaGoster();
                hizBilgiYaz();
                JSONObject app = s.json.optJSONObject("app");
                if (app != null && app.optInt("code") > Api.surum(this)) guncellemeGoster(app.optString("name"), app.optString("url"));
            });
        }).start();
    }

    private void guncellemeGoster(String ad, String url) {
        guncelKutu.removeAllViews();
        LinearLayout k = new LinearLayout(this);
        k.setOrientation(LinearLayout.VERTICAL);
        k.setBackground(kutu(Color.parseColor("#FFF7E6"), Color.parseColor("#F3C26B")));
        k.setPadding(dp(16), dp(12), dp(16), dp(12));
        k.addView(yazi("Uygulamanın yeni sürümü var (" + ad + ")", 16, TURUNCU, true));
        k.addView(yazi("İndirip eskisinin üzerine kurun. Kaydınız silinmez.", 14, MUREKKEP, false));
        Button b = ikinciDugme("Yeni sürümü indir", MAVI);
        b.setOnClickListener(x -> { try { startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(url))); } catch (Exception ignored) {} });
        k.addView(b, bosluk(8));
        guncelKutu.addView(k, new LinearLayout.LayoutParams(-1, -2));
        LinearLayout.LayoutParams p = (LinearLayout.LayoutParams) guncelKutu.getLayoutParams();
        p.bottomMargin = dp(12);
        guncelKutu.setLayoutParams(p);
        guncelKutu.setVisibility(View.VISIBLE);
    }

    /** Merkez "sefer başlat" istediyse sarı bir uyarı kutusu göster */
    private void komutGoster(boolean goster) {
        if (komutKutu == null) return;
        if (!goster) { komutKutu.setVisibility(View.GONE); return; }
        if (komutKutu.getVisibility() == View.VISIBLE) return;
        komutKutu.removeAllViews();
        LinearLayout k = new LinearLayout(this);
        k.setOrientation(LinearLayout.VERTICAL);
        k.setBackground(kutu(Color.parseColor("#FFF7E6"), Color.parseColor("#F3C26B")));
        k.setPadding(dp(16), dp(12), dp(16), dp(12));
        k.addView(yazi("Merkez sefer başlatmanızı istiyor", 16, TURUNCU, true));
        k.addView(yazi("Hazırsanız sefere başlayın; konumunuz gönderilmeye başlar.", 14, MUREKKEP, false));
        Button b = ikinciDugme("Sefere başla", MAVI);
        b.setOnClickListener(x -> seferBaslat());
        k.addView(b, bosluk(8));
        komutKutu.addView(k, new LinearLayout.LayoutParams(-1, -2));
        LinearLayout.LayoutParams p = (LinearLayout.LayoutParams) komutKutu.getLayoutParams();
        p.bottomMargin = dp(12);
        komutKutu.setLayoutParams(p);
        komutKutu.setVisibility(View.VISIBLE);
    }

    /** Sefer kapalıyken merkezin bekleyen komutunu yokla */
    private void komutKontrol() {
        sonKomut = System.currentTimeMillis();
        if (KonumServisi.calisiyor) { komutGoster(false); return; }
        final String tk = Api.token(this);
        new Thread(() -> {
            JSONObject g = new JSONObject();
            try { g.put("token", tk); } catch (Exception ignored) {}
            Api.Sonuc s = Api.post("d_me", g);
            runOnUiThread(() -> {
                if (isFinishing() || dugme == null) return;
                if (!s.ok()) return;
                komutGoster(!KonumServisi.calisiyor && "start".equals(s.json.optString("cmd")));
            });
        }).start();
    }

    /** Bugünün ve son 7 günün özeti */
    private void ozetiTazele() {
        sonOzet = System.currentTimeMillis();
        final String tk = Api.token(this);
        new Thread(() -> {
            JSONObject g = new JSONObject();
            try { g.put("token", tk); } catch (Exception ignored) {}
            Api.Sonuc s = Api.post("d_summary", g);
            runOnUiThread(() -> {
                if (isFinishing() || dugme == null || bugunKutu == null) return;
                if (!s.ok()) {
                    // ilk yüklemede internet yoksa söyle; daha önce gelen özet varsa ekranda kalsın
                    View ikinci = bugunKutu.getChildCount() > 1 ? bugunKutu.getChildAt(1) : null;
                    if (s.kod == 0 && ikinci instanceof TextView && "Yükleniyor…".contentEquals(((TextView) ikinci).getText()))
                        ((TextView) ikinci).setText("İnternet yokken özet görünmez.");
                    return;
                }
                ozetCiz(s.json);
            });
        }).start();
    }

    private void ozetCiz(JSONObject j) {
        JSONObject t = j.optJSONObject("today");
        bugunKutu.removeAllViews();
        bugunKutu.addView(yazi("Bugün", 17, MUREKKEP, true));
        if (t == null || (t.optDouble("km", 0) < 0.05 && t.optLong("moving_s", 0) < 60)) {
            bugunKutu.addView(yazi("Bugün henüz yol yapılmadı.", 14, GRI, false), bosluk(6));
        } else {
            LinearLayout r = new LinearLayout(this);
            r.addView(sayi(km(t.optDouble("km")), "yol"), new LinearLayout.LayoutParams(0, -2, 1));
            r.addView(sayi(sure(t.optLong("moving_s")), "yolda"), new LinearLayout.LayoutParams(0, -2, 1));
            r.addView(sayi(t.optInt("stops") + "", "duraklama"), new LinearLayout.LayoutParams(0, -2, 1));
            bugunKutu.addView(r, bosluk(8));
            String alt = "";
            if (!t.isNull("first_ts")) alt = "İlk hareket " + saat(t.optLong("first_ts"));
            if (t.optInt("max_kmh") > 0) alt += (alt.isEmpty() ? "" : " · ") + "En yüksek hız " + t.optInt("max_kmh") + " km/s";
            if (!alt.isEmpty()) bugunKutu.addView(yazi(alt, 13, GRI, false), bosluk(8));
        }

        haftaKutu.removeAllViews();
        LinearLayout bas = new LinearLayout(this);
        bas.setGravity(Gravity.CENTER_VERTICAL);
        bas.addView(yazi("Son 7 gün", 17, MUREKKEP, true), new LinearLayout.LayoutParams(0, -2, 1));
        bas.addView(yazi(km(j.optDouble("week_km")) + " · " + sure(j.optLong("week_moving_s")), 14, MUREKKEP, true));
        haftaKutu.addView(bas);
        JSONArray days = j.optJSONArray("days");
        SimpleDateFormat in = new SimpleDateFormat("yyyy-MM-dd", TR), out = new SimpleDateFormat("d MMMM EEEE", TR);
        String bugun = in.format(new Date());
        int yazilan = 0;
        if (days != null) for (int i = 0; i < days.length(); i++) {
            JSONObject d = days.optJSONObject(i);
            if (d == null || d.optString("day").equals(bugun)) continue;
            if (d.optDouble("km", 0) < 0.05 && d.optLong("moving_s", 0) < 60) continue;
            String gun;
            try { gun = out.format(in.parse(d.optString("day"))); } catch (Exception e) { gun = d.optString("day"); }
            LinearLayout r = new LinearLayout(this);
            r.setPadding(0, dp(8), 0, dp(8));
            r.addView(yazi(gun, 14, MUREKKEP, false), new LinearLayout.LayoutParams(0, -2, 1));
            r.addView(yazi(km(d.optDouble("km")) + " · " + sure(d.optLong("moving_s")), 14, GRI, false));
            View cz = new View(this); cz.setBackgroundColor(CIZGI);
            haftaKutu.addView(cz, new LinearLayout.LayoutParams(-1, dp(1)));
            haftaKutu.addView(r);
            yazilan++;
        }
        if (yazilan == 0) haftaKutu.addView(yazi("Önceki günlerde kayıtlı yol yok.", 14, GRI, false), bosluk(6));
    }

    private LinearLayout sayi(String deger, String ad) {
        LinearLayout l = new LinearLayout(this);
        l.setOrientation(LinearLayout.VERTICAL);
        l.addView(yazi(deger, 20, MUREKKEP, true));
        l.addView(yazi(ad, 13, GRI, false));
        return l;
    }

    private static String saat(long ts) {
        return new SimpleDateFormat("HH:mm", TR).format(new Date(ts * 1000));
    }

    private final Runnable yenile = new Runnable() {
        @Override public void run() {
            if (dugme == null) return;
            if (Api.token(MainActivity.this) == null) { kayitEkrani(KonumServisi.ayrinti); return; }
            boolean on = KonumServisi.calisiyor;
            durumBaslik.setText(on || !KonumServisi.durum.startsWith("Sefer") ? KonumServisi.durum : (Api.aktif(MainActivity.this) ? "Sefer devam ediyor" : "Sefer başlamadı"));
            durumAyrinti.setText(KonumServisi.ayrinti);
            if (on && KonumServisi.seferBasi > 0) {
                seferSure.setVisibility(View.VISIBLE);
                seferSure.setText("Sefer süresi: " + sure((System.currentTimeMillis() - KonumServisi.seferBasi) / 1000));
            } else seferSure.setVisibility(View.GONE);
            boolean sorun = on && (KonumServisi.durum.startsWith("GPS") || KonumServisi.durum.startsWith("İnternet"));
            durumKutu.setBackground(kutu(sorun ? Color.parseColor("#FFF4E5") : on ? Color.parseColor("#E7F6EE") : Color.parseColor("#EEF1F7"), 0));
            dugme.setText(on ? "Seferi bitir" : "Sefere başla");
            dugme.setBackground(kutu(on ? KIRMIZI : MAVI, 0));

            // hız göstergesi
            hizKutu.setVisibility(on ? View.VISIBLE : View.GONE);
            int kmh = KonumServisi.hizKmh;
            hizYazi.setText(kmh >= 0 ? String.valueOf(kmh) : "–");
            if (KonumServisi.hizAsildi) {
                hizKutu.setBackground(kutu(KIRMIZI, 0));
                hizYazi.setTextColor(Color.WHITE);
                hizAlt.setTextColor(Color.WHITE);
                hizAlt.setText("km/s · Hız sınırını aştınız, yavaşlayın");
            } else {
                hizKutu.setBackground(kutu(Color.WHITE, CIZGI));
                hizYazi.setTextColor(MUREKKEP);
                hizAlt.setTextColor(GRI);
                int s = Api.hizSiniri(MainActivity.this);
                hizAlt.setText(s > 0 ? "km/s · sınır " + s : "km/s");
            }
            // özet dakikada bir tazelenir
            if (System.currentTimeMillis() - sonOzet > 60000) ozetiTazele();
            // sefer kapalıyken merkezin komutu 20 saniyede bir yoklanır; sefer sürerken kutu gizlenir
            if (on) komutGoster(false);
            else if (System.currentTimeMillis() - sonKomut > 20000) komutKontrol();
            h.postDelayed(this, 1000);
        }
    };

    // ---------- sefer ----------
    private void seferBaslat() {
        mesaj.setText("");
        List<String> iste = new ArrayList<>();
        if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            iste.add(Manifest.permission.ACCESS_FINE_LOCATION);
            iste.add(Manifest.permission.ACCESS_COARSE_LOCATION);
        }
        if (Build.VERSION.SDK_INT >= 33 && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED)
            iste.add(Manifest.permission.POST_NOTIFICATIONS);
        if (!iste.isEmpty()) { requestPermissions(iste.toArray(new String[0]), IZIN); return; }
        LocationManager lm = (LocationManager) getSystemService(LOCATION_SERVICE);
        if (!lm.isProviderEnabled(LocationManager.GPS_PROVIDER)) {
            mesaj.setText("Telefonun konum (GPS) ayarı kapalı. Açıp geri dönün.");
            try { startActivity(new Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS)); } catch (Exception ignored) {}
            return;
        }
        Api.aktif(this, true);
        Api.p(this).edit().remove("sefer_basi").apply();
        KonumServisi.baslat(this);
        pilIzniIste(false);
    }

    private void seferBitir() {
        Api.aktif(this, false);
        KonumServisi.durdur(this);
        h.postDelayed(this::ozetiTazele, 4000);
    }

    private void pilIzniIste(boolean elle) {
        PowerManager pm = (PowerManager) getSystemService(POWER_SERVICE);
        if (pm.isIgnoringBatteryOptimizations(getPackageName())) {
            if (elle) mesaj.setText("Pil tasarrufu Takipçim için zaten kapalı.");
            return;
        }
        if (!elle && Api.p(this).getBoolean("pil_soruldu", false)) return;
        Api.p(this).edit().putBoolean("pil_soruldu", true).apply();
        try {
            startActivity(new Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:" + getPackageName())));
        } catch (Exception e) {
            try { startActivity(new Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS)); } catch (Exception ignored) {}
        }
    }

    @Override
    public void onRequestPermissionsResult(int kod, String[] izinler, int[] sonuc) {
        if (kod != IZIN) return;
        if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED) {
            seferBaslat();
        } else {
            mesaj.setText("Konum izni verilmeden sefer başlatılamaz. Ayarlar > Uygulamalar > Takipçim Şoför > İzinler bölümünden konuma izin verin.");
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        // servis kapandıysa (telefon yeniden açıldı vb.) ve sefer sürüyorsa yeniden başlat
        if (Api.token(this) != null && Api.aktif(this) && !KonumServisi.calisiyor
                && checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED) {
            KonumServisi.baslat(this);
        }
        try { getSystemService(NotificationManager.class).cancel(AcilisAlici.BILDIRIM); } catch (Exception ignored) {}
        if (dugme != null) { h.removeCallbacks(yenile); h.post(yenile); }
    }

    @Override
    protected void onPause() { super.onPause(); h.removeCallbacks(yenile); }
}

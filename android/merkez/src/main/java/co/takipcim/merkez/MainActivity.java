package co.takipcim.merkez;

import android.Manifest;
import android.app.Activity;
import android.content.ContentValues;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Environment;
import android.print.PrintAttributes;
import android.print.PrintDocumentAdapter;
import android.print.PrintManager;
import android.provider.MediaStore;
import android.view.Gravity;
import android.view.View;
import android.util.Base64;
import android.webkit.CookieManager;
import android.webkit.JavascriptInterface;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.URLUtil;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import org.json.JSONObject;

import java.io.File;
import java.io.FileOutputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

/** Takipçim merkez paneli: takipcim.co sitesini uygulama içinde açar. */
public class MainActivity extends Activity {
    static final String SITE = "https://takipcim.co/";
    static final String HOST = "takipcim.co";
    static final int DOSYA_SEC = 11, IZIN_BILDIRIM = 12, IZIN_DOSYA = 13;
    static final int LACIVERT = Color.parseColor("#0F1B3D"), MAVI = Color.parseColor("#1240E0");

    private WebView web;
    private LinearLayout offline, guncel;
    private ProgressBar yukleniyor;
    private ValueCallback<Uri[]> dosyaCevap;
    private String acilacak;                // bildirimden gelindiyse açılacak sekme
    private String[] bekleyenDosya;         // izin beklerken kaydedilecek dosya (ad, tür)
    private byte[] bekleyenVeri;

    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        cubuklar(this, LACIVERT);
        FrameLayout root = new FrameLayout(this);
        LinearLayout dikey = new LinearLayout(this);
        dikey.setOrientation(LinearLayout.VERTICAL);
        guncel = new LinearLayout(this);
        guncel.setVisibility(View.GONE);
        dikey.addView(guncel, new LinearLayout.LayoutParams(-1, -2));
        web = new WebView(this);
        dikey.addView(web, new LinearLayout.LayoutParams(-1, 0, 1));
        root.addView(dikey, new FrameLayout.LayoutParams(-1, -1));
        yukleniyor = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        yukleniyor.setMax(100);
        root.addView(yukleniyor, new FrameLayout.LayoutParams(-1, dp(4), Gravity.TOP));
        offline = buildOffline();
        root.addView(offline, new FrameLayout.LayoutParams(-1, -1));
        setContentView(root);

        CookieManager.getInstance().setAcceptCookie(true);
        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setCacheMode(WebSettings.LOAD_DEFAULT);
        s.setUserAgentString(s.getUserAgentString() + " TakipcimMerkez/" + surumAdi());
        web.addJavascriptInterface(new Kopru(), "TakipcimApp");
        web.setWebChromeClient(new WebChromeClient() {
            @Override public void onProgressChanged(WebView v, int p) {
                yukleniyor.setProgress(p);
                yukleniyor.setVisibility(p >= 100 ? View.GONE : View.VISIBLE);
            }
            // logo yükleme gibi "dosya seç" düğmeleri için
            @Override public boolean onShowFileChooser(WebView v, ValueCallback<Uri[]> cb, FileChooserParams prm) {
                if (dosyaCevap != null) dosyaCevap.onReceiveValue(null);
                dosyaCevap = cb;
                try { startActivityForResult(prm.createIntent(), DOSYA_SEC); }
                catch (Exception e) { dosyaCevap = null; return false; }
                return true;
            }
        });
        web.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView v, WebResourceRequest r) {
                Uri u = r.getUrl();
                boolean bizim = HOST.equals(u.getHost()) || ("www." + HOST).equals(u.getHost());
                // APK indirme bağlantıları tarayıcıda açılsın (uygulama içinden kurulamaz)
                if (bizim && !u.getPath().endsWith(".apk")) return false;
                try { startActivity(new Intent(Intent.ACTION_VIEW, u)); } catch (Exception ignored) {}
                return true; // WhatsApp, harita, telefon vb. kendi uygulamasında açılır
            }
            @Override
            public void onPageFinished(WebView v, String url) {
                CookieManager.getInstance().flush();
                // indirilen dosyanın sayfadaki adını hatırla
                v.evaluateJavascript("(function(){if(window.__tkDinle)return;window.__tkDinle=1;var f=function(e){var a=e.target&&e.target.closest?e.target.closest('a[download]'):null;if(a)window.__tkAd=a.getAttribute('download')||null;};"
                        + "document.addEventListener('click',f,true);var o=HTMLAnchorElement.prototype.click;HTMLAnchorElement.prototype.click=function(){if(this.hasAttribute('download'))window.__tkAd=this.getAttribute('download')||null;return o.apply(this,arguments);};})()", null);
                sekmeAc();
            }
            @Override
            public void onReceivedError(WebView v, WebResourceRequest r, WebResourceError e) {
                if (r.isForMainFrame()) offline.setVisibility(View.VISIBLE);
            }
        });
        // sitedeki "indir" bağlantıları (Excel, PDF, yedek vb.) telefona kaydedilsin
        web.setDownloadListener((url, ua, cd, mime, uzunluk) -> indir(url, cd, mime));
        acilacak = getIntent().getStringExtra("ac");
        if (b != null) web.restoreState(b); else web.loadUrl(SITE);

        UyariIsi.planla(this);
        if (Build.VERSION.SDK_INT >= 33 && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
                && !UyariIsi.p(this).getBoolean("bildirim_soruldu", false)) {
            UyariIsi.p(this).edit().putBoolean("bildirim_soruldu", true).apply();
            requestPermissions(new String[]{Manifest.permission.POST_NOTIFICATIONS}, IZIN_BILDIRIM);
        }
        surumKontrol();
        // Android 13 ve sonrası (16'da zorunlu) yeni geri tuşu düzeni
        if (Build.VERSION.SDK_INT >= 33)
            getOnBackInvokedDispatcher().registerOnBackInvokedCallback(
                    android.window.OnBackInvokedDispatcher.PRIORITY_DEFAULT, this::geri);
    }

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

    @SuppressWarnings("deprecation")
    private int surum() {
        try {
            android.content.pm.PackageInfo i = getPackageManager().getPackageInfo(getPackageName(), 0);
            return Build.VERSION.SDK_INT >= 28 ? (int) i.getLongVersionCode() : i.versionCode;
        } catch (Exception e) { return 0; }
    }
    private String surumAdi() {
        try { return getPackageManager().getPackageInfo(getPackageName(), 0).versionName; } catch (Exception e) { return ""; }
    }

    @Override
    protected void onNewIntent(Intent i) {
        super.onNewIntent(i);
        acilacak = i.getStringExtra("ac");
        sekmeAc();
    }

    /** Bildirimden gelindiyse uyarılar sekmesini aç */
    private void sekmeAc() {
        if (acilacak == null) return;
        final String sekme = acilacak.replaceAll("[^a-z]", "");
        acilacak = null;
        web.postDelayed(() -> web.evaluateJavascript(
                "(function(){try{if(typeof go==='function'&&document.querySelector('#tabs [data-v=\"" + sekme + "\"]'))go('" + sekme + "');}catch(e){}})()", null), 1200);
    }

    /** Sayfanın çağırdığı telefon özellikleri (Excel dosyası kaydetme, yazdırma) */
    class Kopru {
        @JavascriptInterface
        public void saveFile(String ad, String tur, String icerik) {
            runOnUiThread(() -> dosyaKaydet(ad, tur, icerik.getBytes(StandardCharsets.UTF_8)));
        }
        /** İkili dosyalar (PDF, resim vb.) için: içerik base64 olarak gelir */
        @JavascriptInterface
        public void saveFileBase64(String ad, String tur, String b64) {
            final byte[] v;
            try { v = Base64.decode(b64, Base64.DEFAULT); } catch (Exception e) { return; }
            runOnUiThread(() -> dosyaKaydet(ad, tur, v));
        }
        @JavascriptInterface
        public void print(String baslik) {
            runOnUiThread(() -> yazdir(baslik));
        }
        @JavascriptInterface
        public String version() { return surumAdi(); }
    }

    private void dosyaKaydet(String ad, String tur, byte[] veri) {
        ad = ad == null ? "" : ad.replaceAll("[\\\\/:*?\"<>|]", "_");
        if (ad.isEmpty()) ad = "takipcim.csv";
        if (tur == null || tur.isEmpty()) tur = "application/octet-stream";
        try {
            Uri acUri = null;
            if (Build.VERSION.SDK_INT >= 29) {
                ContentValues cv = new ContentValues();
                cv.put(MediaStore.Downloads.DISPLAY_NAME, ad);
                cv.put(MediaStore.Downloads.MIME_TYPE, tur);
                cv.put(MediaStore.Downloads.IS_PENDING, 1);
                Uri u = getContentResolver().insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, cv);
                if (u == null) throw new Exception("kayıt yeri yok");
                try (OutputStream o = getContentResolver().openOutputStream(u)) { o.write(veri); }
                cv.clear(); cv.put(MediaStore.Downloads.IS_PENDING, 0);
                getContentResolver().update(u, cv, null, null);
                acUri = u;
            } else {
                if (checkSelfPermission(Manifest.permission.WRITE_EXTERNAL_STORAGE) != PackageManager.PERMISSION_GRANTED) {
                    bekleyenDosya = new String[]{ad, tur}; bekleyenVeri = veri;
                    requestPermissions(new String[]{Manifest.permission.WRITE_EXTERNAL_STORAGE}, IZIN_DOSYA);
                    return;
                }
                @SuppressWarnings("deprecation")
                File klasor = Environment.getExternalStoragePublicDirectory(Environment.DIRECTORY_DOWNLOADS);
                klasor.mkdirs();
                File f = new File(klasor, ad);
                try (FileOutputStream o = new FileOutputStream(f)) { o.write(veri); }
            }
            Toast.makeText(this, ad + " İndirilenler klasörüne kaydedildi.", Toast.LENGTH_LONG).show();
            if (acUri != null) {
                final Uri u = acUri;
                try {
                    Intent ac = new Intent(Intent.ACTION_VIEW).setDataAndType(u, tur).addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
                    // telefonda bu dosyayı açacak uygulama (Excel, Google E-Tablolar vb.) varsa seçtir
                    if (!getPackageManager().queryIntentActivities(ac, 0).isEmpty())
                        startActivity(Intent.createChooser(ac, "Dosyayı aç"));
                } catch (Exception ignored) {}
            }
        } catch (Exception e) {
            Toast.makeText(this, "Dosya kaydedilemedi.", Toast.LENGTH_LONG).show();
        }
    }

    private void indir(String url, String cd, String mime) {
        if (url.startsWith("blob:") || url.startsWith("data:")) {
            // sayfanın kendi hazırladığı dosya: içeriğini ve adını ("download" adı) sayfadan alıp kaydet
            String ext = android.webkit.MimeTypeMap.getSingleton().getExtensionFromMimeType(mime);
            String yedekAd = "takipcim-" + new java.text.SimpleDateFormat("yyyyMMdd-HHmmss", java.util.Locale.US).format(new java.util.Date())
                    + (ext != null ? "." + ext : "");
            String js = "(function(){var x=new XMLHttpRequest();x.open('GET'," + JSONObject.quote(url) + ");x.responseType='blob';"
                    + "x.onload=function(){var r=new FileReader();r.onloadend=function(){var s=String(r.result);"
                    + "TakipcimApp.saveFileBase64(window.__tkAd||" + JSONObject.quote(yedekAd) + ",x.response.type||" + JSONObject.quote(mime == null ? "" : mime)
                    + ",s.substring(s.indexOf(',')+1));window.__tkAd=null;};r.readAsDataURL(x.response);};x.send();})()";
            web.evaluateJavascript(js, null);
            return;
        }
        if (!url.startsWith("http")) return;
        Toast.makeText(this, "İndiriliyor…", Toast.LENGTH_SHORT).show();
        final String cerez = CookieManager.getInstance().getCookie(url);
        final String ua = web.getSettings().getUserAgentString();
        new Thread(() -> {
            try {
                HttpURLConnection h = (HttpURLConnection) new URL(url).openConnection();
                h.setConnectTimeout(15000); h.setReadTimeout(60000);
                if (cerez != null) h.setRequestProperty("Cookie", cerez);
                h.setRequestProperty("User-Agent", ua);
                if (h.getResponseCode() != 200) throw new Exception("kod " + h.getResponseCode());
                String tur = h.getContentType();
                String ad2 = URLUtil.guessFileName(url, h.getHeaderField("Content-Disposition"), tur);
                java.io.ByteArrayOutputStream bo = new java.io.ByteArrayOutputStream();
                try (java.io.InputStream in = h.getInputStream()) {
                    byte[] t = new byte[8192]; int n;
                    while ((n = in.read(t)) > 0) bo.write(t, 0, n);
                }
                final String tur2 = tur == null ? null : tur.split(";")[0].trim();
                final byte[] v = bo.toByteArray();
                runOnUiThread(() -> dosyaKaydet(ad2, tur2, v));
            } catch (Exception e) {
                runOnUiThread(() -> Toast.makeText(this, "Dosya indirilemedi.", Toast.LENGTH_LONG).show());
            }
        }).start();
    }

    private void yazdir(String baslik) {
        try {
            PrintManager pm = (PrintManager) getSystemService(Context.PRINT_SERVICE);
            String ad = (baslik == null || baslik.isEmpty()) ? "Takipçim rapor" : baslik;
            PrintDocumentAdapter a = web.createPrintDocumentAdapter(ad);
            pm.print(ad, a, new PrintAttributes.Builder()
                    .setMediaSize(PrintAttributes.MediaSize.ISO_A4.asLandscape()).build());
        } catch (Exception e) {
            Toast.makeText(this, "Yazdırma açılamadı.", Toast.LENGTH_LONG).show();
        }
    }

    /** Sitede daha yeni bir merkez uygulaması varsa üstte bildir */
    private void surumKontrol() {
        new Thread(() -> {
            try {
                HttpURLConnection h = (HttpURLConnection) new URL(SITE + "api.php?a=app_version").openConnection();
                h.setConnectTimeout(10000); h.setReadTimeout(10000);
                if (h.getResponseCode() != 200) return;
                JSONObject j = new JSONObject(UyariIsi.oku(h.getInputStream()));
                JSONObject m = j.optJSONObject("merkez");
                if (m == null || m.optInt("code") <= surum()) return;
                final String ad = m.optString("name"), url = m.optString("url");
                runOnUiThread(() -> guncellemeGoster(ad, url));
            } catch (Exception ignored) {}
        }).start();
    }

    private void guncellemeGoster(String ad, String url) {
        guncel.removeAllViews();
        guncel.setOrientation(LinearLayout.HORIZONTAL);
        guncel.setGravity(Gravity.CENTER_VERTICAL);
        guncel.setBackgroundColor(Color.parseColor("#FFF7E6"));
        guncel.setPadding(dp(14), dp(8), dp(8), dp(8));
        TextView t = new TextView(this);
        t.setText("Uygulamanın yeni sürümü var (" + ad + ").");
        t.setTextColor(Color.parseColor("#7A4B00")); t.setTextSize(14);
        guncel.addView(t, new LinearLayout.LayoutParams(0, -2, 1));
        Button b = new Button(this);
        b.setText("İndir"); b.setAllCaps(false); b.setTextColor(Color.WHITE); b.setTypeface(Typeface.DEFAULT_BOLD);
        GradientDrawable g = new GradientDrawable(); g.setColor(MAVI); g.setCornerRadius(dp(8));
        b.setBackground(g);
        b.setOnClickListener(v -> { try { startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(url))); } catch (Exception ignored) {} });
        guncel.addView(b);
        TextView x = new TextView(this);
        x.setText("  ✕  "); x.setTextSize(18); x.setTextColor(Color.parseColor("#7A4B00"));
        x.setOnClickListener(v -> guncel.setVisibility(View.GONE));
        guncel.addView(x);
        guncel.setVisibility(View.VISIBLE);
    }

    private LinearLayout buildOffline() {
        LinearLayout l = new LinearLayout(this);
        l.setOrientation(LinearLayout.VERTICAL);
        l.setGravity(Gravity.CENTER);
        l.setBackgroundColor(Color.parseColor("#F4F6FB"));
        l.setPadding(64, 64, 64, 64);
        TextView t = new TextView(this);
        t.setText("Takipçim'e bağlanılamadı.\nİnternet bağlantınızı kontrol edin.");
        t.setTextSize(18);
        t.setGravity(Gravity.CENTER);
        t.setTextColor(Color.parseColor("#0E1424"));
        Button btn = new Button(this);
        btn.setText("Tekrar dene");
        btn.setAllCaps(false);
        btn.setOnClickListener(v -> { offline.setVisibility(View.GONE); web.reload(); });
        l.addView(t);
        l.addView(btn);
        l.setVisibility(View.GONE);
        return l;
    }

    @Override
    protected void onActivityResult(int kod, int sonuc, Intent veri) {
        if (kod == DOSYA_SEC) {
            if (dosyaCevap != null) dosyaCevap.onReceiveValue(WebChromeClient.FileChooserParams.parseResult(sonuc, veri));
            dosyaCevap = null;
            return;
        }
        super.onActivityResult(kod, sonuc, veri);
    }

    @Override
    public void onRequestPermissionsResult(int kod, String[] izinler, int[] sonuc) {
        if (kod == IZIN_DOSYA && bekleyenDosya != null) {
            String[] d = bekleyenDosya; byte[] v = bekleyenVeri; bekleyenDosya = null; bekleyenVeri = null;
            if (sonuc.length > 0 && sonuc[0] == PackageManager.PERMISSION_GRANTED) dosyaKaydet(d[0], d[1], v);
            else Toast.makeText(this, "Dosyayı kaydetmek için izin gerekiyor.", Toast.LENGTH_LONG).show();
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        web.onResume();
    }

    @Override
    protected void onSaveInstanceState(Bundle out) { super.onSaveInstanceState(out); web.saveState(out); }

    @Override
    protected void onPause() { super.onPause(); web.onPause(); CookieManager.getInstance().flush(); }

    /** Geri tuşu: açık pencere varsa kapat, sonra sayfada geri git, en sonda uygulamadan çık */
    private void geri() {
        if (offline.getVisibility() == View.VISIBLE) { finish(); return; }
        web.evaluateJavascript("(function(){var d=document.querySelector('dialog[open]');if(d){d.close();return 1;}return 0;})()", r -> {
            if ("1".equals(r)) return;
            if (web.canGoBack()) web.goBack(); else finish();
        });
    }

    @SuppressWarnings("deprecation")
    @Override
    public void onBackPressed() { geri(); } // Android 12 ve öncesi
}

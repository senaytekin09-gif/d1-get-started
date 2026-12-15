package co.takipcim.sofor;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;

import org.json.JSONArray;
import org.json.JSONObject;

/**
 * İnternet yokken konumların bekletildiği yer (telefonun içinde küçük bir veritabanı).
 * Her konumun kendi numarası vardır; sunucu "aldım" deyince sadece gönderilen numaralar silinir,
 * bu arada eklenen yeni konumlar asla kaybolmaz.
 */
final class Kuyruk extends SQLiteOpenHelper {
    /** En fazla bu kadar konum saklanır (araç sürekli giderken yaklaşık 8-9 gün). */
    static final int EN_FAZLA = 50000;

    static final class Parca {
        final JSONArray noktalar = new JSONArray();
        long sonId = 0;
    }

    private static Kuyruk tek;
    static synchronized Kuyruk al(Context c) {
        if (tek == null) { tek = new Kuyruk(c.getApplicationContext()); tek.eskiyiTasi(c); }
        return tek;
    }

    private Kuyruk(Context c) { super(c, "kuyruk.db", null, 1); }

    @Override public void onCreate(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE q (id INTEGER PRIMARY KEY AUTOINCREMENT, veri TEXT NOT NULL)");
    }
    @Override public void onUpgrade(SQLiteDatabase db, int o, int n) {}

    /** Eski sürümde telefonda bekleyen konumları yeni yere taşı (bir kez). */
    private void eskiyiTasi(Context c) {
        String eski = Api.p(c).getString("kuyruk", null);
        if (eski == null) return;
        try {
            JSONArray a = new JSONArray(eski);
            SQLiteDatabase db = getWritableDatabase();
            db.beginTransaction();
            try {
                for (int i = 0; i < a.length(); i++) {
                    JSONObject o = a.optJSONObject(i);
                    if (o == null) continue;
                    ContentValues v = new ContentValues(); v.put("veri", o.toString());
                    db.insert("q", null, v);
                }
                db.setTransactionSuccessful();
            } finally { db.endTransaction(); }
        } catch (Exception ignored) {}
        Api.p(c).edit().remove("kuyruk").apply();
    }

    synchronized void ekle(JSONObject nokta) {
        SQLiteDatabase db = getWritableDatabase();
        ContentValues v = new ContentValues(); v.put("veri", nokta.toString());
        long id = db.insert("q", null, v);
        if (id > 0 && id % 500 == 0) {
            // çok uzun süre internet yoksa en eski konumlardan başlayarak yer aç
            db.execSQL("DELETE FROM q WHERE id <= (SELECT MAX(id) FROM q) - " + EN_FAZLA);
        }
    }

    /** Gönderilecek ilk (en eski) konumlar. */
    synchronized Parca ilkler(int adet) {
        Parca p = new Parca();
        try (Cursor c = getReadableDatabase().rawQuery("SELECT id, veri FROM q ORDER BY id LIMIT " + adet, null)) {
            while (c.moveToNext()) {
                try { p.noktalar.put(new JSONObject(c.getString(1))); } catch (Exception ignored) {}
                p.sonId = c.getLong(0);
            }
        }
        return p;
    }

    /** Sunucunun aldığı konumları sil (yalnızca o parçadakiler). */
    synchronized void gonderildi(Parca p) {
        if (p.sonId > 0) getWritableDatabase().delete("q", "id <= ?", new String[]{String.valueOf(p.sonId)});
    }

    synchronized int sayi() {
        try (Cursor c = getReadableDatabase().rawQuery("SELECT COUNT(*) FROM q", null)) {
            return c.moveToFirst() ? c.getInt(0) : 0;
        }
    }

    synchronized void temizle() { getWritableDatabase().delete("q", null, null); }
}

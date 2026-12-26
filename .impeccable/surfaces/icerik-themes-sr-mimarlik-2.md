---
version: 1
slug: "icerik-themes-sr-mimarlik-2"
primary_target: "icerik/themes/sr-mimarlik-2"
related_targets: []
---

# Surface brief: sr-mimarlik-2 (tüm site, demo anasayfa öncelikli)

- Scope: ScriptRaf hazır site teması Mimarlık 2'nin bütün ön yüzü (anasayfa, projeler, proje detay, hakkımızda, hizmetler, blog, iletişim, 404).
- Mode: Persuade (demo gezen ofis sahibi + o ofisin müşterisi).
- Job: ziyaretçi projelere güvenip proje görüşmesi ister; alıcı kendi ofisini bu sitede hayal eder.
- Proof: projeler (fotoğraf), süreç, hizmetler. Gerçek rakam/ödül/yorum yok; demo içeriği uydurma.
- Constraints: PRODUCT.md; builder modülleri, boş modül basılmaz; Sora self-host (OFL, yerel kopya); jQuery yok; uyum sözleşmesi; kompakt aralıklar.
- Assumption (kullanıcı "sana bırakıyorum tamamen" dedi, karar turu sorulmadı): atanan yön doğrudan kuruldu.

## Direction contract

THESIS: Site, hamam kubbesinin fil gözlerinden hacme düşen ışık gibi davranır: koyu, sıcak taş bir iç mekânda fotoğraflar ışığın girdiği açıklıklardır. Kategorinin varsayılanı olan beyaz duvar + tam genişlik slider + eşit kart ızgarasını (ve Mimarlık 1'in keskin galeri sessizliğini) reddeder.

OWN-WORLD: Zemin koyu sıcak taş (#171513), yüzeyler bir ton açık taş, metin kireç beyazı; tek aksiyon rengi "gün ışığı" (soluk sıcak açık ton) — birincil düğme ışıkla dolu hap, koyu yazı. Yoğun içerik bölümleri açık mermer zemine (#ebe7e0) geçer. Biçim dili: hap düğmeler, 1.5–2.5rem köşeli nişler, tek kubbe çerçevesi, küçük dairesel "fil gözü" işaretleri (etiket noktası, bölüm işareti, ilerleme). Sora: ince büyük başlıklar, düzenli gövde.

STORY: Ziyaretçi ilk bakışta bir stüdyonun ışık ve hacimle çalıştığını görür, "Ne yaptırmak istiyorsunuz?" çiplerinden birine dokunup görüşme formunu türü seçili açar; aşağıda esnek nişlerde projeleri, dizinde tüm işleri, süreci ve hizmetleri görür, her bölümde görüşmeye bir adım uzaktadır.

FIRST VIEWPORT: Üstte ortalanmış hap biçimli header (logo, menü, "Görüşme iste" ışık hapı). Altında kenarlardan gutter kadar içeride, üstü sığ kubbe biçimli tek büyük görsel (görünümün ~%78'i); kubbenin tepesinde 7 fil gözü noktası sırayla yanar. Görselin sol altında koyu geçiş üstünde ince büyük başlık + kısa metin; sağ altta "Ne yaptırmak istiyorsunuz?" ve proje türü hap çipleri (çalışan form adımı).

FORM: Kendi listemin 4. sırası (hamam kubbesi ve fil gözü ışığı); seed:55eda47e07dc53f8. Raise (split-flap'tan): proje dizini sabit sütunlu, çizgili satırlar (yıl, konum, tür) — dizin bir tablo gibi taranır. Raise (elbow paneli'nden): yuvarlak çerçeve dekor değil yapı: niş ızgarası sayfanın taşıyıcı sistemidir, bölümler aynı yarıçap dizisiyle birbirine bağlanır. Raise (derin dalış'tan): zemin tonu bölümden bölüme tek eksende değişir (koyu taş → açık mermer → koyu), keyfi sıçrama yok.

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"

=== Mimarlık 2 ===
Contributors: scriptraf
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Mimarlık ve iç mimarlık stüdyoları için ScriptRaf hazır site teması: kubbe biçimli tek kapak, yuvarlak hatlı esnek
bölümler, koyu taş ve açık mermer zeminler.

== Açıklama ==

Sayfalar hazır bölümlerle (modüllerle) kurulur: kapak (hero), giriş, seçili projeler, proje dizini, hizmetler,
süreç, görüş, metin ve görsel, SSS, blog seçkisi, çağrı, proje listesi ve iletişim. Bölümlerin çoğunda zemin
(koyu ya da açık) seçilir; art arda gelen açık bölümler tek bir yuvarlak alanda birleşir. Logo, iletişim bilgileri, sosyal medya ve menü Site Ayarları'ndan
yönetilir. Projeler kendi yazı türüdür (/proje/…), türleri dizinlenen arşiv sayfalarıdır (/projeler/konut/).

Lisans: tema lisansı Görünüm › Tema lisansı ekranından etkinleştirilir. Lisans etkin değilken site yayında
kalır, yalnız sayfa modülleri düzenlenemez.

== Gerekli ve önerilen eklentiler ==

Gerekli: scriptraf-builder.

Önerilen (hazır site paketinde gelir): scriptraf-forms (görüşme ve iletişim formları), scriptraf-seo,
scriptraf-images, scriptraf-svg, scriptraf-languages, scriptraf-admin, scriptraf-duplicate, scriptraf-order,
scriptraf-smtp, scriptraf-redirects, scriptraf-consent, scriptraf-maintenance, scriptraf-guard, scriptraf-folders,
scriptraf-editor.

== Adresler ==

* Liste sayfaları ?sayfa=2 (İngilizcede ?page=2) ile sayfalanır; eski /page/2/ adresleri 301 ile yönlenir.
* Blog /blog/ altındadır: /blog/yazi-adi/, /blog/kategori/…, /blog/etiket/…
* İngilizce adres karşılıkları (scriptraf-languages): proje → project, projeler → projects,
  blog/kategori → blog/category, blog/etiket → blog/tag.

== Test edilen eklentiler ==

scriptraf-builder 1.2.0, scriptraf-forms 1.2.1, scriptraf-seo 1.1.1, scriptraf-svg 1.1.0, scriptraf-images 1.0.0,
scriptraf-languages 1.1.0, scriptraf-guard 1.0.2, scriptraf-demo 1.3.0. 375, 768 ve 1280 piksel genişlikte;
Chromium, WebKit (Safari) ve Gecko (Firefox) motorlarında.

== Kaynaklar ==

* Yazı tipi: Sora — SIL Open Font License 1.1 (assets/fonts/OFL.txt).
* Demo görselleri: pakette fotoğraf yoktur. Demo içeriği kurulurken her fotoğrafın yerine aynı ölçüde sade bir
  yer tutucu görsel üretilir; kendi fotoğraflarınızı Ortam kütüphanesinden değiştirerek koyarsınız. Canlı demodaki
  fotoğraflar Unsplash Lisansı ile yalnız demoda kullanılır, yeniden dağıtılmaz.

== Değişiklikler ==

= 1.0.1 =
* Okunan her yazı alanı (sayfa girişi, süreç ve SSS metinleri, görüşme çağrısı, müşteri görüşü, footer tanıtımı) artık editörle yazılır: kalın, bağlantı, madde listesi ve ana metinlerde tablo eklenebilir; sitede tasarım bozulmadan görünür. Mevcut metinler olduğu gibi kalır.
* Kategori, etiket ve proje türü açıklamaları da editörle yazılır.
* Geniş tablo telefonda kendi içinde kayar, sayfayı yana taşırmaz.
* Diller › Sabit metinler listesinde yalnız ziyaretçinin gördüğü metinler var; panel kılavuzu ve panel etiketleri listeden çıktı.

= 1.0.0 =
* Hero kubbesi sade: üstteki ışık noktaları kaldırıldı.

= 0.1.1 =
* Bağlantı kutuları aramalı: sayfa, proje, yazı ya da kategori adını yazıp listeden seçin; başka siteye bağlantı için adresi yapıştırın. Seçilen sayfanın adı değişse de bağlantı kırılmaz.
* Proje ve yazı seçimi aramalı; seçilenler sürüklenerek sıralanır, sitede bu sırayla görünür.
* Teşekkür e-postasının altında da ScriptRaf satırı yer alır.

= 0.1.0 =
* İlk sürüm.

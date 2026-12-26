# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

İki kitle var; tasarım ikisine de aynı anda hizmet eder.

- **Alıcı:** Türkiye'de mimarlık ve iç mimarlık yapan butik ofislerin sahipleri (2–15 kişilik stüdyolar). ScriptRaf'ın canlı demosunu gezer, "bu benim ofisimin sitesi olabilir mi" diye bakar, temayı satın alıp kendi projeleri ve metinleriyle doldurur. Teknik bilgisi sınırlıdır; içeriği WordPress panelinden (ScriptRaf Builder modülleri) kendisi girer.
- **Ziyaretçi (alıcının müşterisi):** ev, villa, ofis, mağaza ya da restoran yaptırmak isteyen kişi veya işletme. Telefondan ya da masaüstünden gelir, projeleri inceler, ofisin işine güvenip güvenmeyeceğine karar verir ve proje görüşmesi ister.

## Product Purpose

ScriptRaf'ın "Mimarlık" sektöründeki ikinci hazır sitesi (repo: mimarlik-2-scriptraf, tema `sr-mimarlik-2`). Bir mimarlık + iç mimarlık stüdyosunun portföyünü, hizmetlerini ve çalışma biçimini sunan, kurulunca demo gibi açılan WordPress teması.

Başarı: alıcı demoyu görünce kendi ofisini bu sitede hayal eder ve satın alır; kurulumdan sonra sitenin ziyaretçisi projeleri inceleyip proje görüşmesi formunu doldurur.

## Positioning

Aynı sektör için 6–7 farklı tema daha çıkacak; her biri kendine özgü tasarım kimliği taşır ve birbirinin kopyası gibi durmaz. Mimarlık 1 keskin hatlı ("galeri sessizliği": radius 0, tam ekran slider, ince Archivo, tek mürekkep rengi). Mimarlık 2 bilerek ondan ayrışır.

Mimarlık 2 için proje sahibinin sözleri (2026-12-26, bağlayıcı): "öncekinden farklı bir tasarım", "belki tek bir hero, sonrasında daha esnek yapılar, radiuslu bir tasarım", "modern ve premium durmalı", "sana bırakıyorum tamamen". Önceki oturumdaki seri planı da aynı: 2 = yumuşak/yuvarlak köşeli ve esnek.

## Operating Context

- WordPress (classic editor), ScriptRaf temel eklentileri: scriptraf-builder (modüller, ayar sayfaları), scriptraf-forms (proje görüşmesi formu), scriptraf-seo, scriptraf-consent (çerez bandı), scriptraf-languages (isteğe bağlı çoklu dil), scriptraf-images (yüklenen görselleri webp'ye çevirir).
- Tema, ScriptRaf tema-eklenti uyum sözleşmesine uyar (`--sr-*` değişkenleri, `.sr-btn`/`.sr-input`/`.sr-card` sınıfları, slotlar, sağ alt floating yığını). WhatsApp gibi satılan eklentiler temaya sonradan eklenebilir.
- Canlı demo `mimarlik-2-demo.scriptraf.com` alt alan adında olacak; ScriptRaf ürün sayfasındaki cihaz önizlemesi demoyu iframe içinde gösterir. Kurulum ZIP'i aynı demo içeriğinden üretilir.

## Capabilities and Constraints

- Ana eylem: **proje görüşmesi istemek** (iletişim formu). Telefon ve WhatsApp yan yol.
- İçerik türleri: projeler (CPT, tür: mimarlık / iç mimarlık vb.), hizmetler, blog.
- Her bölüm builder modülüdür; müşteri sırasını değiştirebilir, gizleyebilir. Modül boşsa basılmaz, yer tutucu metin yok.
- Yazı tipleri self-host (Google Fonts CDN yok), jQuery yok, ikonlar inline SVG.
- Arayüz metinleri Türkçe ve çevrilebilir.
- Stok fotoğraf satılan pakete girmez; pakette yer tutucu üretilir.

## Brand Commitments

- Ürün markası ScriptRaf; demo sitedeki stüdyo adı uydurmadır (gerçek kişi ya da marka değil). Mimarlık 1'de demo site adı "Scriptraf Mimarlık", logo ScriptRaf logosuydu.
- Footer alt satırında "Designed by" + ScriptRaf logosu (her temada standart).
- Mimarlık 1'in reddedilen ilk yönü ("apartman cephesi": mozaik, pirinç tabela, petrol/okra) "premium his yok, 2010'dan kalma" diye sert biçimde reddedildi; proje sahibinin kendi referansı emrearolat.com.
- Proje sahibinin revize kuralları: premium ama kompakt (modüller arasında boş alan yok), sakin görseller.

## Evidence on Hand

Gerçek müşteri, proje, yorum, ödül ya da rakam yok. Demo içeriği uydurmadır; satın alan ofis kendi içeriğiyle değiştirir. Fotoğraflar ticari kullanımı serbest stok kaynaklardan (Unsplash/Pexels), kaynakları `demo/media/KAYNAKLAR.md`'de.

## Product Principles

1. Projeler satar: fotoğraf her zaman metinden önce gelir.
2. Ziyaretçi her ekranda proje görüşmesine bir adım uzaktadır.
3. Kendi içeriğini giren müşteri tasarımı bozamaz: her modül eksik/uzun içerikte de düzgün durur.
4. Bu tema kendi kimliğini taşır; aynı sektörün diğer ScriptRaf temalarına benzemez.

## Accessibility & Inclusion

WCAG AA kontrast, klavye ile tam kullanım, görünür odak halkası, `prefers-reduced-motion` desteği.

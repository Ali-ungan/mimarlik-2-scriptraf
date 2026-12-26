// sr-mimarlik-2 kılavuz sahneleri. Her sahne: async (p, h, basla) — basla() kaydın kesileceği ilk anı işaretler.
// Sahneler sırayla çalışır (sayfa-yeni'de açılan sayfa menu-duzenle'de kullanılır); önce hazirlik.php çalıştırılır.
import path from 'path';
const Y = f => path.resolve(path.dirname(new URL(import.meta.url).pathname), 'yukle', f);
const modulAc = (p, ad) => p.locator('.srb-module', { has: p.locator('.srb-module__label', { hasText: ad }) }).first();
const kaydetVeBekle = async (p, h, secici) => { await h.tikla(secici, 300); await p.waitForLoadState('networkidle'); await h.bekle(900); };
const medyaSec = p => p.locator('.media-modal:visible .media-button-select');

export default {
	// --- Sayfalar ---
	async 'sayfa-yazi'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Sol menüden Sayfalar\'a girin');
		await h.tikla('#menu-pages > a');
		await h.alt('Düzenlemek istediğiniz sayfanın adına tıklayın');
		await h.tikla('a.row-title:text-is("Ana sayfa")');
		await h.alt('Sayfa bölümlerden oluşur. Değiştirmek istediğiniz bölümün kalemine tıklayın');
		await h.tikla(modulAc(p, 'Stüdyo tanıtımı').locator('.srb-module__edit'));
		await h.alt('Yazıyı değiştirin');
		await h.yaz(p.locator('.srb-module.is-open [data-name="baslik"] textarea'), 'Her yapıya, ışığın içeri nereden gireceğini çizerek başlıyoruz.');
		await h.alt('Tamam\'a basın');
		await h.tikla(p.locator('.srb-module.is-open').getByRole('button', { name: 'Tamam' }));
		await h.alt('Son olarak Güncelle\'ye basın: değişiklik sitede yayına girer');
		await kaydetVeBekle(p, h, '#publish');
		await h.alt('Sonucu görmek için Sayfayı görüntüle\'ye tıklayın');
		await h.tikla('#wp-admin-bar-view > a', 300);
		await p.waitForLoadState('networkidle');
		await h.alt('');
		await h.kaydir(p.getByText('ışığın içeri nereden gireceğini'), 220);
		await h.vurgula(p.getByText('ışığın içeri nereden gireceğini'), 1800);
	},

	async 'sayfa-gorsel'(p, h, basla) {
		await h.git('/wp-admin/post.php?post=76&action=edit');
		basla();
		await h.alt('Fotoğrafını değiştirmek istediğiniz bölümün kalemine tıklayın');
		await h.tikla(modulAc(p, 'Stüdyo tanıtımı').locator('.srb-module__edit'));
		await h.alt('Fotoğrafın yanındaki Değiştir\'e tıklayın');
		await h.tikla(p.locator('.srb-module.is-open [data-name="gorsel"]').getByRole('button', { name: 'Değiştir' }), 1200);
		await h.alt('Bilgisayarınızdan yeni fotoğrafı seçin');
		const yukleSekme = p.locator('.media-modal:visible .media-router button', { hasText: 'Dosya yükle' });
		if (await yukleSekme.count()) await h.tikla(yukleSekme);
		await h.dosya(p.locator('.media-modal:visible').getByRole('button', { name: 'Dosya seçin' }), [Y('atolye.jpg')]);
		await p.locator('.media-modal:visible .attachment.selected:not(.uploading)').first().waitFor({ timeout: 30000 });
		await h.bekle(800);
		await h.alt('Yüklenen fotoğraf seçili gelir. Seç\'e basın');
		await h.tikla(medyaSec(p), 900);
		await h.alt('Tamam\'a, ardından Güncelle\'ye basın');
		await h.tikla(p.locator('.srb-module.is-open').getByRole('button', { name: 'Tamam' }));
		await kaydetVeBekle(p, h, '#publish');
		await h.alt('İpucu: dikey fotoğraf istenen yerlerde, alanın altındaki ölçüye uygun fotoğraf yükleyin');
		await h.bekle(1600);
	},

	async 'sayfa-modul'(p, h, basla) {
		await h.git('/wp-admin/post.php?post=78&action=edit');
		basla();
		await h.alt('Sayfaya yeni bir bölüm eklemek için Modül ekle\'ye tıklayın');
		await h.kaydir(p.getByRole('button', { name: 'Modül ekle' }), 420);
		await h.tikla(p.getByRole('button', { name: 'Modül ekle' }), 900);
		await h.alt('Bölümler sayfalara göre gruplanmıştır. Eklemek istediğinizi seçin');
		await h.tikla(p.locator('.srb-picker__item[data-srb-pick]:visible', { hasText: 'Metin ve fotoğraf' }).first(), 1200);
		await h.alt('Yeni bölümün içeriğini doldurup Tamam\'a basın');
		await h.yaz(p.locator('.srb-module.is-open [data-name="baslik"] :is(input, textarea)').first(), 'Ödüllerimiz', { temizle: false });
		await h.tikla(p.locator('.srb-module.is-open').getByRole('button', { name: 'Tamam' }));
		await h.alt('Sırasını değiştirmek için soldaki tutamaçtan tutup sürükleyin');
		const son = p.locator('.srb-module').last();
		await h.kaydir(son, 420);
		await h.surukle(son.locator('.srb-handle'), modulAc(p, 'Görüşme çağrısı'));
		await h.alt('Güncelle\'ye basınca yeni sıra sitede görünür');
		await h.ustegit();
		await kaydetVeBekle(p, h, '#publish');
		await h.bekle(600);
	},

	async 'sayfa-gizle'(p, h, basla) {
		await h.git('/wp-admin/post.php?post=78&action=edit');
		basla();
		await h.alt('Bir bölümü silmeden geçici olarak kaldırmak için üç noktaya tıklayın');
		const m = modulAc(p, 'Görüşme çağrısı');
		await h.kaydir(m, 380);
		await h.tikla(m.locator('.srb-menu summary'));
		await h.alt('Sitede gizle\'yi seçin. Bölüm panelde kalır, sitede görünmez');
		await h.tikla(m.locator('[data-srb-hide]'), 900);
		await h.vurgula(m.locator('.srb-pill'), 1400);
		await h.alt('Aynı menüden yukarı/aşağı taşıyabilir, kopyalayabilir ya da silebilirsiniz');
		await h.tikla(m.locator('.srb-menu summary'), 1800);
		await h.tikla(m.locator('.srb-menu summary'), 400);
		await h.alt('Değişikliği yayına almak için Güncelle\'ye basın');
		await h.ustegit();
		await kaydetVeBekle(p, h, '#publish');
	},

	async 'sayfa-yeni'(p, h, basla) {
		await h.git('/wp-admin/edit.php?post_type=page');
		basla();
		await h.alt('Yeni sayfa için Sayfa ekle\'ye tıklayın');
		await h.tikla('.page-title-action', 900);
		await h.alt('Sayfanın adını yazın');
		await h.yaz('#title', 'Basında biz');
		await h.alt('Modül ekle ile sayfanıza bölüm ekleyin');
		await h.tikla(p.getByRole('button', { name: 'Modül ekle' }), 900);
		await h.tikla(p.locator('.srb-tab', { hasText: 'Tümü' }));
		await h.tikla(p.locator('.srb-picker__item[data-srb-pick]:visible', { hasText: 'Metin ve fotoğraf' }).first(), 1200);
		await h.alt('Başlığı ve metni yazın');
		const acik = p.locator('.srb-module.is-open');
		await h.yaz(acik.locator('[data-name="baslik"] :is(input, textarea)').first(), 'Hakkımızda çıkan yazılar');
		await h.alt('Tamam\'a basın, ardından Yayınla ile sayfayı açın');
		await h.tikla(acik.getByRole('button', { name: 'Tamam' }));
		await kaydetVeBekle(p, h, '#publish');
		await h.alt('Sayfa yayında. Menüye eklemek için kılavuzdaki Menü bölümüne bakın');
		await h.bekle(1800);
	},

	// --- Projeler ---
	async 'proje-ekle'(p, h, basla) {
		await h.git('/wp-admin/edit.php?post_type=proje');
		basla();
		await h.alt('Yeni proje için Proje ekle\'ye tıklayın');
		await h.tikla('.page-title-action', 900);
		await h.alt('Proje adını ve tanıtım yazısını yazın');
		await h.yaz('#title', 'Moda Köşkü', { temizle: false });
		await h.tikla('#content-tmce', 300).catch(() => {});
		const govde = p.frameLocator('#content_ifr').locator('body');
		await h.tikla(p.locator('#content_ifr'), 200);
		await govde.pressSequentially('Moda\'da denize bakan ahşap bir köşkün, aslına sadık kalarak yeniden yaşanır hale getirilmesi.', { delay: 30 });
		await h.alt('Proje künyesini doldurun. Boş bıraktığınız alan sitede görünmez');
		await h.kaydir('#postbox-container-2 [data-name="konum"]', 260);
		await h.yaz('[data-name="konum"] input', 'Moda, İstanbul', { temizle: false });
		await h.yaz('[data-name="yil"] input', '2025', { temizle: false });
		await h.yaz('[data-name="alan"] input', '240', { temizle: false });
		await h.yaz('[data-name="kapsam"] input', 'Restorasyon, iç mimari', { temizle: false });
		await h.alt('Proje fotoğraflarını Görsel ekle ile yükleyin');
		await h.tikla(p.getByRole('button', { name: 'Görsel ekle' }), 1200);
		const ys = p.locator('.media-modal:visible .media-router button', { hasText: 'Dosya yükle' });
		if (await ys.count()) await h.tikla(ys);
		await h.dosya(p.locator('.media-modal:visible').getByRole('button', { name: 'Dosya seçin' }), [Y('salon.jpg'), Y('mutfak.jpg'), Y('cephe.jpg')]);
		await p.waitForFunction(() => document.querySelectorAll('.media-modal .attachment.uploading').length === 0 && document.querySelectorAll('.media-modal .attachment.selected').length >= 3, null, { timeout: 60000 });
		await h.bekle(800);
		await h.alt('Yüklenen fotoğraflar seçili gelir. Seç\'e basın');
		await h.tikla(medyaSec(p), 1000);
		await h.alt('Sağdan proje türünü işaretleyin');
		await h.ustegit();
		await h.tikla(p.locator('#proje_turuchecklist label', { hasText: 'Konut' }));
		await h.alt('Kapak fotoğrafı için Öne çıkarılmış görseli ayarla\'ya tıklayın');
		await h.kaydir('#set-post-thumbnail', 300);
		await h.tikla('#set-post-thumbnail', 1500);
		await h.tikla(p.locator('.media-modal:visible .attachment').first());
		await h.tikla(medyaSec(p), 1000);
		await h.alt('Yayınla\'ya basın: proje Projeler sayfasında yerini alır');
		await h.ustegit();
		await kaydetVeBekle(p, h, '#publish');
		await h.tikla('#wp-admin-bar-view > a', 300);
		await p.waitForLoadState('networkidle');
		await h.alt('');
		await h.bekle(1200);
		await h.kaydir(p.getByText('Restorasyon, iç mimari').first(), 300);
		await h.bekle(1200);
	},

	async 'proje-sira'(p, h, basla) {
		await h.git('/wp-admin/edit.php?post_type=proje');
		basla();
		await h.alt('Projelerin sitedeki sırası bu listedeki sıradır');
		await h.bekle(600);
		await h.alt('Bir projeyi satırından tutup istediğiniz yere sürükleyin');
		const satir = p.locator('#the-list tr', { hasText: 'Bozcaada Bağ Evi' });
		await h.kaydir(satir, 420);
		await h.surukle(satir.locator('td.column-taxonomy-proje_turu, td').last(), p.locator('#the-list tr').first());
		await h.alt('Yeni sıra kendiliğinden kaydedilir');
		await h.bekle(1200);
		await h.git('/projeler/');
		await h.alt('');
		await h.kaydir(p.getByText('Bozcaada Bağ Evi').first(), 300);
		await h.vurgula(p.locator('a', { hasText: 'Bozcaada Bağ Evi' }).first(), 1600);
	},

	// --- Blog ---
	async 'yazi-ekle'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Yazılar menüsünden Yazı ekle\'ye girin');
		await h.uzerine('#menu-posts > a');
		await h.tikla('#menu-posts a[href="post-new.php"]', 900);
		await h.alt('Başlığı ve yazının metnini yazın');
		await h.yaz('#title', 'Eski bir evi yenilerken neye dikkat etmeli?', { temizle: false });
		const govde = p.frameLocator('#content_ifr').locator('body');
		await h.tikla(p.locator('#content_ifr'), 200);
		await govde.pressSequentially('Eski bir evde işe her zaman taşıyıcı sistemle başlıyoruz. Duvarları yıkmadan önce yapının nasıl ayakta durduğunu anlamak gerekir.', { delay: 25 });
		await h.alt('Araç çubuğuyla başlık, kalın yazı, liste ve bağlantı ekleyebilirsiniz');
		await h.vurgula('#wp-content-editor-container .mce-toolbar-grp', 1500);
		await h.alt('Sağdan kategorisini seçin');
		await h.tikla(p.locator('#categorychecklist label').nth(1));
		await h.alt('Kapak fotoğrafı için Öne çıkarılmış görseli ayarla\'ya tıklayın');
		await h.kaydir('#set-post-thumbnail', 300);
		await h.tikla('#set-post-thumbnail', 1500);
		await h.tikla(p.locator('.media-modal:visible .attachment').filter({ hasNot: p.locator('img[src*="scriptraf"]') }).nth(3));
		await h.tikla(medyaSec(p), 1000);
		await h.alt('Yayınla\'ya basın. Yazı Blog sayfasında en üste gelir');
		await h.ustegit();
		await kaydetVeBekle(p, h, '#publish');
		await h.bekle(900);
	},

	// --- Görseller ---
	async 'ortam-yukle'(p, h, basla) {
		await h.git('/wp-admin/upload.php');
		basla();
		await h.alt('Bütün fotoğraf ve dosyalarınız Ortamlar\'dadır');
		await h.bekle(600);
		await h.alt('Yeni dosya için Ortam dosyası ekle\'ye, ardından Dosya seçin\'e tıklayın');
		await h.tikla('.page-title-action', 900);
		await h.dosya(p.getByRole('button', { name: 'Dosya seçin' }).first(), [Y('ekip-calisma.jpg')]);
		await p.locator('.attachment.selected:not(.uploading), .attachment:not(.uploading)').first().waitFor({ timeout: 30000 });
		await h.bekle(1500);
		await h.alt('Fotoğraflar yüklenirken küçültülüp hızlı açılan biçime çevrilir');
		await h.bekle(1200);
		await h.alt('Fotoğrafa tıklayıp Alternatif metin yazın: görme engelliler ve Google için');
		await h.tikla(p.locator('.attachments .attachment').first(), 1200);
		await h.yaz('#attachment-details-two-column-alt-text', 'Maket üzerinde çalışan ekip', { temizle: false });
		await h.alt('Değişiklik kendiliğinden kaydedilir');
		await h.bekle(1500);
	},

	// --- Menü ---
	async 'menu-duzenle'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Site Ayarları > Menü\'ye girin');
		await h.uzerine('#toplevel_page_srb-genel > a');
		await h.tikla('#toplevel_page_srb-genel a[href$="page=srb-menu"]', 900);
		await h.alt('Yeni bağlantı için Bağlantı ekle\'ye tıklayın');
		await h.tikla(p.getByRole('button', { name: 'Bağlantı ekle' }).last(), 700);
		await h.alt('Menüde görünecek adı yazın');
		await p.evaluate(() => { document.activeElement.closest('[data-srb-row]').dataset.srkYeni = '1'; });
		await h.yaz('[data-srk-yeni] [data-name="baslik"] input', 'Konut projeleri', { temizle: false });
		await h.alt('Bağlantı kutusuna sayfanın adını yazıp listeden seçin: sayfa, proje, yazı ya da kategori');
		await h.yaz('[data-srk-yeni] [data-name="url"] .srb-lookup__search', 'Konut', { temizle: false });
		const konut = p.locator('[data-srk-yeni] .srb-lookup__option').filter({ has: p.locator('.srb-lookup__url', { hasText: '/projeler/konut/' }) }).first();
		await konut.waitFor({ timeout: 10000 });
		await h.bekle(600);
		await h.tikla(konut, 900);
		await h.alt('Sırayı değiştirmek için soldaki çizgilerden tutup sürükleyin');
		const blog = p.locator('[data-srb-row]', { hasText: 'Blog' }).first();
		await h.surukle(blog.locator('.srb-handle').first(), p.locator('[data-srb-row]', { hasText: 'Hakkımızda' }).first());
		await h.alt('Kaydet\'e basın');
		await kaydetVeBekle(p, h, p.getByRole('button', { name: 'Kaydet' }).last());
		await h.git('/');
		await h.alt('');
		await h.vurgula('header nav', 1800);
	},

	// --- Site bilgileri ---
	async 'site-iletisim'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Telefon, e-posta, adres ve sosyal medya: Site Ayarları > İletişim');
		await h.uzerine('#toplevel_page_srb-genel > a');
		await h.tikla('#toplevel_page_srb-genel a[href$="page=srb-iletisim"]', 900);
		await h.alt('Bilgiyi değiştirin. Sitede geçtiği her yerde birlikte değişir');
		await h.yaz('[data-name="telefon"] input', '+90 216 555 01 99');
		await h.alt('Sosyal medya hesabı eklemek için adresini yapıştırın');
		await h.tikla(p.getByRole('button', { name: 'Hesap ekle' }));
		await h.yaz(p.locator('[data-name="sosyal"] input:visible, [data-type="repeater"] input[type="url"]:visible').last(), 'https://www.youtube.com/', { temizle: false });
		await h.alt('Kaydet\'e basın');
		await kaydetVeBekle(p, h, p.getByRole('button', { name: 'Kaydet' }).last());
		await h.git('/');
		await h.alt('');
		await p.evaluate(() => window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' }));
		await h.bekle(1300);
		await h.vurgula(p.locator('footer a[href^="tel:"]').first(), 1600);
	},

	async 'site-logo'(p, h, basla) {
		await h.git('/wp-admin/admin.php?page=srb-genel');
		basla();
		await h.alt('Logo ve site adı Site Ayarları > Genel\'dedir');
		await h.bekle(500);
		await h.alt('Logoyu değiştirmek için Değiştir\'e tıklayın');
		await h.tikla(p.locator('[data-name="logo"]').getByRole('button', { name: 'Değiştir' }), 1300);
		await h.alt('Dosya yükle sekmesinden logonuzu yükleyip Seç\'e basın');
		const yukle = p.locator('.media-modal:visible .media-router button', { hasText: 'Dosya yükle' });
		if (await yukle.count()) await h.tikla(yukle, 900);
		await h.uzerine(p.locator('.media-modal:visible').getByRole('button', { name: 'Dosya seçin' }));
		await h.bekle(1200);
		await h.tikla(p.locator('.media-modal:visible .media-modal-close'), 600);
		await h.alt('Koyu zemin logosu, footer gibi koyu alanlarda kullanılan açık renkli logodur');
		await h.vurgula('[data-name="logo_beyaz"], [data-name="logo_acik"], [data-name*="koyu"]', 1600).catch(() => h.bekle(1600));
		await h.alt('Metinler sekmesinde üstteki düğmenin ve footer\'ın yazıları vardır. Sonra Kaydet\'e basın');
		await h.tikla(p.locator('.srb-tab', { hasText: 'Metinler' }), 1600);
		await h.uzerine(p.getByRole('button', { name: 'Kaydet' }).last());
		await h.bekle(800);
	},

	// --- Formlar ---
	async 'form-gonderim'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Sitedeki formlardan gelen mesajlar Formlar > Gönderimler\'dedir');
		await h.tikla('#toplevel_page_srf-entries > a', 900);
		await h.alt('Formu seçin');
		await h.tikla(p.getByText('Görüşme formu').first(), 900);
		await h.alt('Mesajın tamamını görmek için Görüntüle\'ye tıklayın');
		await h.tikla(p.getByRole('link', { name: 'Görüntüle' }).or(p.getByRole('button', { name: 'Görüntüle' })).first(), 1800);
		await p.keyboard.press('Escape');
		await h.bekle(500);
		await h.alt('Listeyi Excel ya da CSV olarak indirebilir, yazdırabilirsiniz');
		await h.vurgula(p.getByRole('button', { name: 'Excel' }).or(p.getByRole('link', { name: 'Excel' })).first(), 1600);
		await h.alt('Tarih süzgeciyle belli bir dönemin gönderimlerini görebilirsiniz');
		await h.bekle(1500);
	},

	async 'form-alici'(p, h, basla) {
		await h.git('/wp-admin/admin.php?page=srf-entries');
		basla();
		await h.alt('Form bildirimlerinin gideceği adres: Formlar > Ayarlar');
		await h.tikla('#toplevel_page_srf-entries a[href$="page=srf-settings"]', 900);
		await h.alt('Kendi e-posta adresinizi yazın. Birden çok adresi virgülle ayırın');
		await h.yaz(p.locator('input[type="email"], input[name*="recip"], input[name*="alici"]').first(), 'studyo@ornekmimarlik.com');
		await h.alt('Ayarları kaydet\'e basın');
		await kaydetVeBekle(p, h, p.getByRole('button', { name: 'Ayarları kaydet' }));
		await h.alt('Yeni gönderim gelince bu adrese e-posta gelir');
		await h.bekle(1500);
	},

	// --- Diller ---
	async 'sabit-metin'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Düğme ve başlık gibi sabit yazılar: Diller > Sabit metinler');
		await h.uzerine('#toplevel_page_srl-languages > a');
		await h.tikla('#toplevel_page_srl-languages a[href$="page=srl-strings"]', 900);
		await h.alt('Değiştirmek istediğiniz metni bulun (Ctrl+F ile aratabilirsiniz)');
		const alan = p.getByPlaceholder('Takip', { exact: true }).first();
		await h.kaydir(alan, 360);
		await h.alt('Yeni metni yazın. Boş bırakırsanız varsayılan metin kullanılır');
		await h.yaz(alan, 'Bizi takip edin', { temizle: false });
		await h.alt('Kaydet\'e basın');
		await h.ustegit();
		await kaydetVeBekle(p, h, p.getByRole('button', { name: 'Kaydet' }).first());
		await h.git('/');
		await h.alt('');
		await p.evaluate(() => window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' }));
		await h.bekle(1300);
		await h.vurgula(p.getByText('Bizi takip edin').first(), 1800);
	},

	// --- SEO ---
	async 'seo-sayfa'(p, h, basla) {
		await h.git('/wp-admin/post.php?post=71&action=edit');
		basla();
		await h.alt('Her sayfanın altında Arama motoru ve paylaşım kutusu vardır');
		await h.kaydir(p.getByText('Arama motoru ve paylaşım').first(), 120);
		await h.alt('Google\'da bulunmak istediğiniz aramayı yazın');
		await h.yaz('[data-name="seo_odak"] input', 'mimarlık hizmetleri', { temizle: false });
		await h.alt('Google\'da görünecek başlığı ve açıklamayı yazın');
		await h.yaz('[data-name="seo_baslik"] input', 'Mimarlık ve iç mimarlık hizmetleri | Kuzguncuk, İstanbul', { temizle: false });
		await h.yaz('[data-name="seo_aciklama"] textarea', 'Yeni yapı, iç mekân, restorasyon ve otel projelerinde ilk eskizden şantiyeye kadar mimarlık hizmetleri. İlk görüşme ücretsiz.', { temizle: false });
		await h.alt('Güncelle\'ye basın. Sağdaki SEO kontrolü neyin iyi olduğunu gösterir');
		await h.ustegit();
		await kaydetVeBekle(p, h, '#publish');
		await h.kaydir(p.getByText('SEO kontrolü').first(), 120);
		await h.vurgula('#srseo_kontrol, .postbox:has(h2:text("SEO kontrolü"))', 2000).catch(() => h.bekle(2000));
	},

	// --- Yedek ---
	async 'yedek-al'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Sitenin tam yedeği: soldaki Yedekler');
		await h.tikla('#toplevel_page_srbk-yedekler > a', 900);
		await h.alt('Yedek al\'a basın ve bitene kadar sayfayı açık tutun');
		const once = await p.getByRole('link', { name: 'İndir' }).count();
		await h.tikla(p.getByRole('button', { name: 'Yedek al' }), 1800);
		h.kes();
		await p.waitForFunction(n => [...document.querySelectorAll('a')].filter(a => a.textContent.trim() === 'İndir').length > n, once, { timeout: 120000 });
		h.kes();
		await h.bekle(600);
		await h.alt('Yedeği İndir ile bilgisayarınıza alın. Son 3 yedek panelde saklanır');
		await h.vurgula(p.getByRole('link', { name: 'İndir' }).first(), 1600);
		await h.alt('Geri yükleme adımları aynı sayfadadır');
		await h.tikla(p.getByText('Yedek nasıl geri yüklenir?'), 2200);
	},

	// --- Hesap ---
	async 'parola'(p, h, basla) {
		await h.git('/wp-admin/');
		basla();
		await h.alt('Sağ üstteki adınıza tıklayıp profilinize girin');
		await h.tikla('#wp-admin-bar-my-account > a', 900);
		await h.alt('Hesap yönetimi bölümünde Yeni parola ayarla\'ya tıklayın');
		await h.kaydir('.wp-generate-pw', 300);
		await h.tikla('.wp-generate-pw', 900);
		await h.alt('Güçlü bir parola önerilir; dilerseniz kendi parolanızı yazın');
		await h.bekle(1500);
		await h.alt('Profili güncelle\'ye basınca yeni parola geçerli olur');
		await h.kaydir('#submit', 400);
		await h.vurgula('#submit', 1600);
		await h.tikla('.wp-cancel-pw', 600).catch(() => {});
	},
};

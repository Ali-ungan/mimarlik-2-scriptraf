<?php
/**
 * Kullanım kılavuzunun içeriği (scriptraf-admin › Kılavuz ekranı gösterir).
 * Videolar kilavuz/video'dadır; kilavuz/kayit/sahneler.mjs ile yeniden kaydedilir.
 *
 * @package Mimarl_k_2
 */

$v = fn( $ad ) => get_theme_file_uri( 'kilavuz/video/' . $ad . '.mp4' );

return array(
	'sayfalar'  => array(
		'baslik'   => __( 'Sayfalar', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Sayfalardaki yazıları, fotoğrafları ve bölümleri değiştirin, yeni sayfa açın.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-admin-page',
		'anahtar'  => 'ana sayfa hakkımızda hizmetler iletişim modül bölüm metin',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Sayfadaki bir yazıyı değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'sayfa-yazi' ),
				'adimlar' => array(
					__( 'Soldan <strong>Sayfalar</strong>\'a girin ve sayfanın adına tıklayın.', 'sr-mimarlik-2' ),
					__( 'Sayfa bölümlerden oluşur. Değiştirmek istediğiniz bölümün <strong>kalem</strong> simgesine tıklayın.', 'sr-mimarlik-2' ),
					__( 'Yazıyı değiştirip <strong>Tamam</strong>\'a basın.', 'sr-mimarlik-2' ),
					__( 'Sağ üstteki <strong>Güncelle</strong>\'ye basın. Değişiklik ancak bu düğmeyle yayına girer.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Yıldızlı (*) alanlar zorunludur. Boş bıraktığınız alanlar sitede görünmez.', 'sr-mimarlik-2' ),
				'git'     => 'edit.php?post_type=page',
			),
			array(
				'baslik'  => __( 'Bir fotoğrafı değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'sayfa-gorsel' ),
				'adimlar' => array(
					__( 'Fotoğrafın olduğu bölümün kalemine tıklayın.', 'sr-mimarlik-2' ),
					__( 'Fotoğrafın yanındaki <strong>Değiştir</strong>\'e tıklayın.', 'sr-mimarlik-2' ),
					__( '<strong>Dosya yükle</strong> sekmesinden bilgisayarınızdaki fotoğrafı seçin ya da <strong>Ortam kitaplığı</strong>\'ndan daha önce yüklediğiniz bir fotoğrafa tıklayın.', 'sr-mimarlik-2' ),
					__( '<strong>Seç</strong>\'e, sonra <strong>Tamam</strong>\'a ve <strong>Güncelle</strong>\'ye basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Alanın altında önerilen biçim yazar (örneğin "Dikey, 4:5"). Bu orana yakın fotoğraf kırpılmadan en iyi görünür. Video yükleyebileceğiniz alanlar MP4 ya da WebM kabul eder.', 'sr-mimarlik-2' ),
			),
			array(
				'baslik'  => __( 'Bölüm ekleme ve sırasını değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'sayfa-modul' ),
				'adimlar' => array(
					__( 'Sayfanın bölüm listesinin altındaki <strong>Modül ekle</strong>\'ye tıklayın.', 'sr-mimarlik-2' ),
					__( 'Bölümler sayfalara göre gruplanmıştır; görseline bakarak birini seçin. <strong>Tümü</strong> sekmesi hepsini gösterir.', 'sr-mimarlik-2' ),
					__( 'Açılan pencerede içeriği doldurup <strong>Tamam</strong>\'a basın.', 'sr-mimarlik-2' ),
					__( 'Sırasını değiştirmek için bölümü soldaki <strong>tutamaçtan</strong> tutup sürükleyin.', 'sr-mimarlik-2' ),
					__( '<strong>Güncelle</strong>\'ye basın.', 'sr-mimarlik-2' ),
				),
			),
			array(
				'baslik'  => __( 'Bölümü gizleme, kopyalama ya da silme', 'sr-mimarlik-2' ),
				'video'   => $v( 'sayfa-gizle' ),
				'adimlar' => array(
					__( 'Bölümün sağındaki <strong>üç noktaya</strong> tıklayın.', 'sr-mimarlik-2' ),
					__( '<strong>Sitede gizle</strong>: bölüm panelde kalır, sitede görünmez. Aynı yerden yeniden gösterebilirsiniz.', 'sr-mimarlik-2' ),
					__( '<strong>Kopyasını ekle</strong>, <strong>Yukarı/Aşağı taşı</strong> ve <strong>Sil</strong> de bu menüdedir.', 'sr-mimarlik-2' ),
					__( '<strong>Güncelle</strong>\'ye basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Emin değilseniz silmek yerine gizleyin; içerik kaybolmaz.', 'sr-mimarlik-2' ),
			),
			array(
				'baslik'  => __( 'Yeni sayfa açma', 'sr-mimarlik-2' ),
				'video'   => $v( 'sayfa-yeni' ),
				'adimlar' => array(
					__( '<strong>Sayfalar › Sayfa ekle</strong>\'ye girin ve sayfanın adını yazın.', 'sr-mimarlik-2' ),
					__( '<strong>Modül ekle</strong> ile bölümleri ekleyip doldurun.', 'sr-mimarlik-2' ),
					__( '<strong>Yayınla</strong>\'ya basın.', 'sr-mimarlik-2' ),
					__( 'Sayfanın menüde görünmesi için <strong>Menü</strong> konusuna bakın.', 'sr-mimarlik-2' ),
				),
				'git'     => 'post-new.php?post_type=page',
			),
		),
	),

	'projeler'  => array(
		'baslik'   => __( 'Projeler', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Yeni proje ekleyin, fotoğraflarını yükleyin, sitedeki sırasını belirleyin.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-building',
		'anahtar'  => 'portfolyo galeri künye proje türü',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Yeni proje ekleme', 'sr-mimarlik-2' ),
				'video'   => $v( 'proje-ekle' ),
				'adimlar' => array(
					__( '<strong>Projeler › Proje ekle</strong>\'ye girin; adını ve tanıtım yazısını yazın.', 'sr-mimarlik-2' ),
					__( '<strong>Proje künyesi</strong>ni doldurun: konum, yıl, alan, durum, kapsam. Boş bıraktığınız satır sitede görünmez.', 'sr-mimarlik-2' ),
					__( '<strong>Görsel ekle</strong> ile proje fotoğraflarını yükleyin; birden çok fotoğrafı aynı anda seçebilirsiniz.', 'sr-mimarlik-2' ),
					__( 'Sağdan <strong>proje türünü</strong> işaretleyin.', 'sr-mimarlik-2' ),
					__( 'Kapak fotoğrafı için <strong>Öne çıkarılmış görseli ayarla</strong>\'ya tıklayıp bir fotoğraf seçin.', 'sr-mimarlik-2' ),
					__( '<strong>Yayınla</strong>\'ya basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Fotoğrafları geniş kenarı en az 2048 piksel olacak biçimde yükleyin; site onları kendisi küçültür. Galeride 6 ve daha fazla fotoğraf üç sütunlu dizilir.', 'sr-mimarlik-2' ),
				'git'     => 'post-new.php?post_type=proje',
			),
			array(
				'baslik'  => __( 'Projelerin sırasını değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'proje-sira' ),
				'adimlar' => array(
					__( '<strong>Projeler</strong> listesine girin.', 'sr-mimarlik-2' ),
					__( 'Projeyi satırından tutup istediğiniz yere sürükleyin.', 'sr-mimarlik-2' ),
					__( 'Sıra kendiliğinden kaydedilir; Projeler sayfası ve ana sayfa bu sırayı kullanır.', 'sr-mimarlik-2' ),
				),
				'git'     => 'edit.php?post_type=proje',
			),
			array(
				'baslik'  => __( 'Proje türü ekleme', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Projeler › Proje türleri</strong>\'ne girin.', 'sr-mimarlik-2' ),
					__( 'Türün adını yazıp <strong>Yeni proje türü ekle</strong>\'ye basın.', 'sr-mimarlik-2' ),
					__( 'Projeler sayfasındaki süzgeçte, içinde en az bir proje olan türler görünür.', 'sr-mimarlik-2' ),
				),
				'git'     => 'edit-tags.php?taxonomy=proje_turu&post_type=proje',
			),
		),
	),

	'blog'      => array(
		'baslik'   => __( 'Blog yazıları', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Yazı ekleyin, kategorilere ayırın, kapak fotoğrafı seçin.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-admin-post',
		'anahtar'  => 'makale haber kategori etiket',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Yeni yazı ekleme', 'sr-mimarlik-2' ),
				'video'   => $v( 'yazi-ekle' ),
				'adimlar' => array(
					__( '<strong>Yazılar › Yazı ekle</strong>\'ye girin.', 'sr-mimarlik-2' ),
					__( 'Başlığı ve metni yazın. Araç çubuğuyla ara başlık, kalın yazı, liste, bağlantı ve fotoğraf ekleyebilirsiniz.', 'sr-mimarlik-2' ),
					__( 'Sağdan <strong>kategorisini</strong> seçin.', 'sr-mimarlik-2' ),
					__( '<strong>Öne çıkarılmış görseli ayarla</strong> ile kapak fotoğrafını seçin.', 'sr-mimarlik-2' ),
					__( '<strong>Yayınla</strong>\'ya basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Yazıyı hemen yayınlamak istemiyorsanız <strong>Taslak olarak kaydet</strong>\'e basın. İleri bir tarihte yayınlamak için Yayınla kutusundaki tarihi değiştirin.', 'sr-mimarlik-2' ),
				'git'     => 'post-new.php',
			),
			array(
				'baslik'  => __( 'Kategori ekleme ve düzenleme', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Yazılar › Kategoriler</strong>\'e girin.', 'sr-mimarlik-2' ),
					__( 'Yeni kategori için adını yazıp <strong>Yeni kategori ekle</strong>\'ye basın.', 'sr-mimarlik-2' ),
					__( 'Var olanı değiştirmek için adının altındaki <strong>Düzenle</strong>\'ye tıklayın.', 'sr-mimarlik-2' ),
				),
				'git'     => 'edit-tags.php?taxonomy=category',
			),
		),
	),

	'gorseller' => array(
		'baslik'   => __( 'Fotoğraf ve dosyalar', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Fotoğraf yükleyin, açıklamasını yazın, klasörlere ayırın.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-format-image',
		'anahtar'  => 'ortam görsel resim yükle alternatif metin klasör pdf',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Fotoğraf yükleme ve açıklama yazma', 'sr-mimarlik-2' ),
				'video'   => $v( 'ortam-yukle' ),
				'adimlar' => array(
					__( '<strong>Ortamlar</strong>\'a girin ve <strong>Ortam dosyası ekle</strong>\'ye tıklayın.', 'sr-mimarlik-2' ),
					__( 'Dosyaları sürükleyip bırakın ya da <strong>Dosya seçin</strong>\'e tıklayın.', 'sr-mimarlik-2' ),
					__( 'Yüklenen fotoğrafa tıklayıp <strong>Alternatif metin</strong> alanına fotoğrafta ne olduğunu yazın. Değişiklik kendiliğinden kaydedilir.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Fotoğraflar yüklenirken küçültülür ve hızlı açılan biçime çevrilir. Alternatif metin, görme engelli ziyaretçiler ve Google için fotoğrafı anlatır.', 'sr-mimarlik-2' ),
				'git'     => 'upload.php',
			),
			array(
				'baslik'  => __( 'Dosyaları klasörlere ayırma', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Ortamlar</strong> sayfasının solundaki <strong>Yeni klasör</strong> ile klasör açın.', 'sr-mimarlik-2' ),
					__( 'Bir dosyaya tıklayıp ayrıntılardaki <strong>Klasör</strong> alanından klasörünü seçin.', 'sr-mimarlik-2' ),
					__( 'Soldaki klasör adına tıklayınca yalnız o klasördeki dosyalar görünür.', 'sr-mimarlik-2' ),
				),
			),
		),
	),

	'menu'      => array(
		'baslik'   => __( 'Menü', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Üstteki ve alttaki menüye bağlantı ekleyin, sırasını değiştirin.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-menu',
		'anahtar'  => 'bağlantı link header footer açılır',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Menüye bağlantı ekleme ve sıralama', 'sr-mimarlik-2' ),
				'video'   => $v( 'menu-duzenle' ),
				'adimlar' => array(
					__( '<strong>Site Ayarları › Menü</strong>\'ye girin.', 'sr-mimarlik-2' ),
					__( '<strong>Bağlantı ekle</strong>\'ye tıklayın; menüde görünecek adı yazın. Bağlantı kutusuna sayfanın adını yazıp listeden seçin: sayfa, proje, yazı ya da kategori olabilir. Başka bir siteye bağlanacaksanız adresi yapıştırın.', 'sr-mimarlik-2' ),
					__( 'Sırayı değiştirmek için bağlantıyı soldaki çizgilerden tutup sürükleyin.', 'sr-mimarlik-2' ),
					__( '<strong>Kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Bir bağlantının altına açılır menü eklemek için <strong>Alt bağlantı ekle</strong>\'yi kullanın. Sayfanın en altındaki menü <strong>Alt menü</strong> sekmesindedir.', 'sr-mimarlik-2' ),
				'git'     => 'admin.php?page=srb-menu',
			),
		),
	),

	'site'      => array(
		'baslik'   => __( 'Logo ve iletişim bilgileri', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Telefon, e-posta, adres, sosyal medya, logo ve site adı.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-store',
		'anahtar'  => 'telefon adres instagram sosyal medya logo site adı footer',
		'gorevler' => array(
			array(
				'baslik'  => __( 'İletişim bilgilerini ve sosyal medyayı değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'site-iletisim' ),
				'adimlar' => array(
					__( '<strong>Site Ayarları › İletişim</strong>\'e girin.', 'sr-mimarlik-2' ),
					__( 'Telefonu, e-postayı ya da adresi değiştirin. Sitede geçtiği her yerde birlikte değişir.', 'sr-mimarlik-2' ),
					__( 'Sosyal medya hesabı için <strong>Hesap ekle</strong>\'ye tıklayıp adresini yapıştırın; platform adresten tanınır.', 'sr-mimarlik-2' ),
					__( '<strong>Kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'git'     => 'admin.php?page=srb-iletisim',
			),
			array(
				'baslik'  => __( 'Logoyu değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'site-logo' ),
				'adimlar' => array(
					__( '<strong>Site Ayarları › Genel</strong>\'e girin.', 'sr-mimarlik-2' ),
					__( '<strong>Logo</strong>\'nun yanındaki <strong>Değiştir</strong>\'e tıklayın, logonuzu yükleyip <strong>Seç</strong>\'e basın.', 'sr-mimarlik-2' ),
					__( '<strong>Koyu zemin logosu</strong>, footer gibi koyu alanlarda kullanılan beyaz ya da açık renkli logodur.', 'sr-mimarlik-2' ),
					__( '<strong>Kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Logoyu SVG ya da arka planı saydam PNG olarak yükleyin; önerilen yükseklik 64 pikseldir.', 'sr-mimarlik-2' ),
				'git'     => 'admin.php?page=srb-genel',
			),
			array(
				'baslik'  => __( 'Site adını değiştirme', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Ayarlar › Genel</strong>\'e girin.', 'sr-mimarlik-2' ),
					__( '<strong>Site başlığı</strong> ve <strong>Slogan</strong>\'ı değiştirin.', 'sr-mimarlik-2' ),
					__( 'Sayfanın altındaki <strong>Değişiklikleri kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Site adı tarayıcı sekmesinde ve Google sonuçlarında görünür.', 'sr-mimarlik-2' ),
				'git'     => 'options-general.php',
			),
		),
	),

	'formlar'   => array(
		'baslik'   => __( 'Formlar ve gelen mesajlar', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Sitedeki formlardan gelen mesajları görün, bildirim adresini değiştirin.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-email',
		'anahtar'  => 'mesaj başvuru iletişim görüşme e-posta bildirim excel',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Gelen mesajları görme ve indirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'form-gonderim' ),
				'adimlar' => array(
					__( '<strong>Formlar › Gönderimler</strong>\'e girin ve formu seçin.', 'sr-mimarlik-2' ),
					__( 'Mesajın tamamını görmek için <strong>Görüntüle</strong>\'ye tıklayın.', 'sr-mimarlik-2' ),
					__( 'Listeyi <strong>Excel</strong> ya da <strong>CSV</strong> olarak indirebilir, yazdırabilirsiniz. Tarih süzgeciyle belli bir dönemi seçin.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Son gelen mesajlar Başlangıç sayfasında da görünür.', 'sr-mimarlik-2' ),
				'git'     => 'admin.php?page=srf-entries',
			),
			array(
				'baslik'  => __( 'Bildirimlerin geleceği e-posta adresi', 'sr-mimarlik-2' ),
				'video'   => $v( 'form-alici' ),
				'adimlar' => array(
					__( '<strong>Formlar › Ayarlar</strong>\'a girin.', 'sr-mimarlik-2' ),
					__( '<strong>Bildirim adresi</strong>ne kendi e-posta adresinizi yazın. Birden çok adresi virgülle ayırın.', 'sr-mimarlik-2' ),
					__( '<strong>Ayarları kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Bir formun bildirimini başka bir adrese göndermek için <strong>Formlar › Formlar</strong>\'dan formu açın ve <strong>Yönetici maili</strong> sekmesindeki alıcıyı değiştirin. E-postalar gelmiyorsa ScriptRaf desteğe yazın.', 'sr-mimarlik-2' ),
				'git'     => 'admin.php?page=srf-settings',
			),
		),
	),

	'metinler'  => array(
		'baslik'   => __( 'Sabit metinler ve diller', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Düğme ve başlık gibi sabit yazıları değiştirin, siteye yeni dil ekleyin.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-translation',
		'anahtar'  => 'çeviri ingilizce dil düğme yazısı',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Sabit bir metni değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'sabit-metin' ),
				'adimlar' => array(
					__( '<strong>Diller › Sabit metinler</strong>\'e girin.', 'sr-mimarlik-2' ),
					__( 'Değiştirmek istediğiniz metni bulun; aramak için klavyede <strong>Ctrl+F</strong> (Mac\'te Cmd+F) kullanabilirsiniz.', 'sr-mimarlik-2' ),
					__( 'Yeni metni yazın. Boş bırakırsanız gri görünen varsayılan metin kullanılır.', 'sr-mimarlik-2' ),
					__( '<strong>Kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Üstteki "Görüşme iste" düğmesinin yazısı ve bağlantısı <strong>Site Ayarları › Genel › Metinler</strong>\'dedir.', 'sr-mimarlik-2' ),
				'git'     => 'admin.php?page=srl-strings',
			),
			array(
				'baslik'  => __( 'Siteye yeni dil ekleme', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Diller › Diller</strong>\'de dili seçip <strong>Dili ekle</strong>\'ye basın. Siz yayınlayana kadar yeni dili yalnız yöneticiler görür.', 'sr-mimarlik-2' ),
					__( 'Sayfa, proje ve yazı listelerinde her içeriğin yanında o dile kopyalama düğmesi çıkar. Kopyalayıp metinleri çevirin ve kaydedin.', 'sr-mimarlik-2' ),
					__( '<strong>Sabit metinler</strong>\'de yeni dilin sekmesindeki metinleri çevirin.', 'sr-mimarlik-2' ),
					__( 'Hepsi hazır olunca <strong>Diller</strong> ekranından dili yayına alın.', 'sr-mimarlik-2' ),
				),
				'git'     => 'admin.php?page=srl-languages',
			),
		),
	),

	'seo'       => array(
		'baslik'   => __( 'Google ve paylaşım (SEO)', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Sayfaların Google\'da ve sosyal medyada nasıl görüneceğini belirleyin.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-search',
		'anahtar'  => 'google arama başlık açıklama anahtar kelime paylaşım',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Bir sayfanın Google başlığı ve açıklaması', 'sr-mimarlik-2' ),
				'video'   => $v( 'seo-sayfa' ),
				'adimlar' => array(
					__( 'Sayfayı, projeyi ya da yazıyı açın ve aşağıdaki <strong>Arama motoru ve paylaşım</strong> kutusuna inin.', 'sr-mimarlik-2' ),
					__( '<strong>Odak anahtar kelime</strong>ye Google\'da bulunmak istediğiniz aramayı yazın.', 'sr-mimarlik-2' ),
					__( '<strong>Başlık</strong> (60 karaktere kadar) ve <strong>Açıklama</strong> (150–160 karakter) yazın.', 'sr-mimarlik-2' ),
					__( '<strong>Güncelle</strong>\'ye basın. Sağdaki <strong>SEO kontrolü</strong> kutusu Google önizlemesini ve eksikleri gösterir.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Boş bırakırsanız sayfanın adı ve metni kullanılır. Paylaşım sekmesinden WhatsApp ve sosyal medyada görünecek başlık ve fotoğrafı ayrıca seçebilirsiniz. Sitenin geneli için <strong>Site Ayarları › SEO</strong>\'ya bakın.', 'sr-mimarlik-2' ),
			),
		),
	),

	'yedek'     => array(
		'baslik'   => __( 'Yedekler', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Sitenin tam yedeğini alın, bilgisayarınıza indirin, gerekince geri yükleyin.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-backup',
		'anahtar'  => 'yedek geri yükleme taşıma hosting zip',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Yedek alma ve indirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'yedek-al' ),
				'adimlar' => array(
					__( 'Soldan <strong>Yedekler</strong>\'e girin ve <strong>Yedek al</strong>\'a basın.', 'sr-mimarlik-2' ),
					__( 'Bitene kadar sayfayı açık tutun. Sayfa kapanırsa yedek kaldığı yerden devam eder.', 'sr-mimarlik-2' ),
					__( '<strong>İndir</strong> ile yedeği bilgisayarınıza alın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Büyük bir değişiklikten önce yedek alın. Sunucuda son 3 yedek saklanır; sunucuda duran yedek sunucuyla birlikte kaybolabileceği için bilgisayarınıza da indirin.', 'sr-mimarlik-2' ),
				'git'     => 'admin.php?page=srbk-yedekler',
			),
			array(
				'baslik'  => __( 'Yedeği geri yükleme ya da başka sunucuya taşıma', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( 'Hosting dosya yöneticisinde sitenin klasörünü boşaltın (ya da yeni bir klasör açın).', 'sr-mimarlik-2' ),
					__( 'Yedek ZIP\'ini bu klasöre yükleyip açın ve boş bir veritabanı oluşturun.', 'sr-mimarlik-2' ),
					__( 'Sitenin adresine gidin: kurulum ekranı açılır. Veritabanı bilgilerini ve lisans anahtarınızı yazıp <strong>Geri yükle</strong>\'ye basın.', 'sr-mimarlik-2' ),
					__( 'Yedekteki kullanıcılar ve parolalar aynen gelir; site adresi değiştiyse kendiliğinden düzeltilir.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Lisans başka bir adreste etkinse önce eski siteden kaldırın ya da ScriptRaf hesabınızdaki Lisanslar bölümünden serbest bırakın.', 'sr-mimarlik-2' ),
			),
		),
	),

	'hesap'     => array(
		'baslik'   => __( 'Parola ve kullanıcılar', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Parolanızı değiştirin, ekibinize panel hesabı açın.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-admin-users',
		'anahtar'  => 'şifre giriş kullanıcı ekle editör yönetici',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Parolanızı değiştirme', 'sr-mimarlik-2' ),
				'video'   => $v( 'parola' ),
				'adimlar' => array(
					__( 'Sağ üstteki adınıza tıklayıp profilinize girin.', 'sr-mimarlik-2' ),
					__( '<strong>Hesap yönetimi</strong> bölümünde <strong>Yeni parola ayarla</strong>\'ya tıklayın.', 'sr-mimarlik-2' ),
					__( 'Önerilen güçlü parolayı kullanın ya da kendi parolanızı yazın.', 'sr-mimarlik-2' ),
					__( '<strong>Profili güncelle</strong>\'ye basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Panelin giriş adresi sitenizin adresinin sonuna <strong>/scpanel</strong> eklenerek açılır. Parolanızı unutursanız giriş ekranındaki <strong>Parolanızı mı unuttunuz?</strong> bağlantısını kullanın.', 'sr-mimarlik-2' ),
				'git'     => 'profile.php',
			),
			array(
				'baslik'  => __( 'Ekibinize kullanıcı açma', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Kullanıcılar › Kullanıcı ekle</strong>\'ye girin.', 'sr-mimarlik-2' ),
					__( 'Kullanıcı adını ve e-posta adresini yazın.', 'sr-mimarlik-2' ),
					__( 'Rolünü seçin: içerik girecek kişi için <strong>Editör</strong>, her şeyi yönetecek kişi için <strong>Yönetici</strong>.', 'sr-mimarlik-2' ),
					__( '<strong>Yeni kullanıcı ekle</strong>\'ye basın; kişiye parolasını belirleyeceği bir e-posta gider.', 'sr-mimarlik-2' ),
				),
				'git'     => 'user-new.php',
			),
		),
	),

	'diger'     => array(
		'baslik'   => __( 'Diğer ayarlar', 'sr-mimarlik-2' ),
		'aciklama' => __( 'Bakım modu, çerez bandı, yönlendirmeler ve izleme kodları.', 'sr-mimarlik-2' ),
		'ikon'     => 'dashicons-admin-settings',
		'anahtar'  => 'bakım çerez kvkk yönlendirme 301 google analytics izleme kodu',
		'gorevler' => array(
			array(
				'baslik'  => __( 'Siteyi bakıma alma', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Site Ayarları › Bakım modu</strong>\'na girin ve <strong>Bakım modunu aç</strong>\'ı işaretleyin.', 'sr-mimarlik-2' ),
					__( 'Ziyaretçilerin göreceği başlığı ve metni yazıp <strong>Kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'not'     => __( 'Panele giriş yapmış yöneticiler ve editörler siteyi normal görür. İşiniz bitince işareti kaldırmayı unutmayın.', 'sr-mimarlik-2' ),
				'git'     => 'admin.php?page=srb-bakim',
			),
			array(
				'baslik'  => __( 'Çerez bandı ve KVKK metni', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Site Ayarları › Çerez bandı</strong>\'na girin.', 'sr-mimarlik-2' ),
					__( 'Bandın başlığını, metnini ve "Ayrıntılı bilgi" bağlantısının açacağı KVKK sayfasını seçin.', 'sr-mimarlik-2' ),
					__( '<strong>Kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
				),
				'git'     => 'admin.php?page=srb-cerez',
			),
			array(
				'baslik'  => __( 'Google Analytics gibi izleme kodları', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Site Ayarları › İzleme kodları</strong>\'na girin.', 'sr-mimarlik-2' ),
					__( 'Kodu türüne göre <strong>Analiz</strong>, <strong>Pazarlama</strong> ya da <strong>İşlevsel</strong> sekmesine yapıştırın.', 'sr-mimarlik-2' ),
					__( '<strong>Kaydet</strong>\'e basın. Kod yalnız ziyaretçi çerez bandında o kategoriye izin verince çalışır.', 'sr-mimarlik-2' ),
				),
				'git'     => 'admin.php?page=srb-izleme',
			),
			array(
				'baslik'  => __( 'Eski bir adresi yenisine yönlendirme', 'sr-mimarlik-2' ),
				'adimlar' => array(
					__( '<strong>Site Ayarları › Yönlendirmeler</strong>\'e girin.', 'sr-mimarlik-2' ),
					__( 'Eski adresi ve yeni adresi yazıp <strong>Kaydet</strong>\'e basın.', 'sr-mimarlik-2' ),
					__( 'Aşağıdaki <strong>Bulunamayan sayfalar</strong> listesi, ziyaretçilerin açamadığı adresleri gösterir; satırdan doğrudan yönlendirebilirsiniz.', 'sr-mimarlik-2' ),
				),
				'git'     => 'admin.php?page=srb-yonlendirme',
			),
		),
	),
);
